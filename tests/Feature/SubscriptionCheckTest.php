<?php

namespace Tests\Feature;

use App\Mail\RemovalApprovalNeeded;
use App\Mail\SubscriptionEnded;
use App\Mail\SubscriptionEndingSoon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Payments\FakeGateway;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SubscriptionCheckTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-26 07:00');
        $this->seed(ProductSeeder::class);
        Mail::fake();

        $this->staff = User::create(['email' => 'staff@example.test', 'password' => 'a-long-password']);
        $this->staff->is_admin = true;
        $this->staff->save();
    }

    private function subscription(string $endsOn, string $email = 'member@example.test', string $startsOn = '2025-12-01'): Subscription
    {
        $user = User::firstOrCreate(['email' => $email], ['password' => 'a-long-password']);

        return Subscription::create([
            'user_id' => $user->id, 'product_id' => Product::where('code', 'yearly')->value('id'),
            'starts_on' => $startsOn, 'ends_on' => $endsOn, 'status' => 'active',
        ]);
    }

    public function test_a_reminder_goes_out_once_a_week_before_the_end(): void
    {
        $soon = $this->subscription('2026-12-01');
        $this->subscription('2027-03-01', 'later@example.test');

        $this->artisan('subscriptions:check')->assertSuccessful();
        $this->artisan('subscriptions:check')->assertSuccessful();

        Mail::assertSent(SubscriptionEndingSoon::class, 1);
        Mail::assertSent(SubscriptionEndingSoon::class, fn ($mail) => $mail->hasTo('member@example.test'));
        $this->assertNotNull($soon->fresh()->reminder_sent_at);
    }

    public function test_an_ended_subscription_waits_for_staff_and_keeps_access(): void
    {
        $ended = $this->subscription('2026-11-25');
        $course = Course::create(['title' => 'Mollie payments', 'slug' => 'mollie-payments', 'status' => 'live']);

        $this->artisan('subscriptions:check')->assertSuccessful();

        $ended->refresh();
        $this->assertSame('pending_removal', $ended->status);
        $this->assertSame('not_renewed', $ended->removal_reason);
        Mail::assertSent(RemovalApprovalNeeded::class, fn ($mail) => $mail->hasTo('staff@example.test') && $mail->subscriptions->count() === 1);
        Mail::assertNotSent(SubscriptionEnded::class);

        $this->assertTrue($ended->user->canWatch($course), 'access stays until a person decides');
    }

    public function test_staff_are_asked_only_once(): void
    {
        $this->subscription('2026-11-25');

        $this->artisan('subscriptions:check');
        $this->artisan('subscriptions:check');

        Mail::assertSent(RemovalApprovalNeeded::class, 1);
    }

    public function test_a_failed_renewal_payment_is_named_as_the_reason(): void
    {
        $ended = $this->subscription('2026-11-25');
        Order::create([
            'user_id' => $ended->user_id, 'product_id' => Product::where('code', 'yearly')->value('id'),
            'country' => 'BE', 'price_excl_cents' => 14900, 'status' => 'failed', 'ordered_on' => '2026-11-20',
        ]);

        $this->artisan('subscriptions:check');

        $this->assertSame('payment_failed', $ended->fresh()->removal_reason);
    }

    public function test_a_renewed_subscription_is_closed_quietly(): void
    {
        $old = $this->subscription('2026-11-25');
        $this->subscription('2027-11-25', startsOn: '2026-11-26');

        $this->artisan('subscriptions:check');

        $this->assertSame('expired', $old->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_staff_approve_and_the_customer_gets_the_ended_mail(): void
    {
        $ended = $this->subscription('2026-11-25');
        $this->artisan('subscriptions:check');

        $this->actingAs($this->staff)->post("/admin/subscriptions/{$ended->id}/approve")
            ->assertRedirect('/admin/subscriptions');

        $ended->refresh();
        $this->assertSame('expired', $ended->status);
        $this->assertNotNull($ended->ended_notice_sent_at);
        $this->assertNull($ended->user->currentSubscription());
        Mail::assertSent(SubscriptionEnded::class, fn ($mail) => $mail->hasTo('member@example.test'));
    }

    public function test_staff_keep_gives_fourteen_more_days(): void
    {
        $ended = $this->subscription('2026-11-25');
        $this->artisan('subscriptions:check');

        $this->actingAs($this->staff)->post("/admin/subscriptions/{$ended->id}/keep");

        $ended->refresh();
        $this->assertSame('active', $ended->status);
        $this->assertSame('2026-12-10', $ended->ends_on->toDateString());
        $this->assertNull($ended->removal_reason);
        Mail::assertNotSent(SubscriptionEnded::class);
    }

    public function test_customers_cannot_approve(): void
    {
        $ended = $this->subscription('2026-11-25');
        $this->artisan('subscriptions:check');

        $this->actingAs($ended->user)->post("/admin/subscriptions/{$ended->id}/approve")->assertForbidden();
        $this->assertSame('pending_removal', $ended->fresh()->status);
    }

    public function test_the_admin_page_lists_what_to_decide(): void
    {
        $this->subscription('2026-11-25');
        $this->subscription('2026-11-30', 'soon@example.test');
        $this->artisan('subscriptions:check');

        $this->actingAs($this->staff)->get('/admin/subscriptions')
            ->assertOk()
            ->assertSee('Waiting for your decision (1)')
            ->assertSee('member@example.test')
            ->assertSee('soon@example.test');
    }

    public function test_renewing_after_the_end_closes_the_waiting_one(): void
    {
        $ended = $this->subscription('2026-11-25');
        $this->artisan('subscriptions:check');

        $this->actingAs($ended->user)->get('/order/yearly')->assertOk();

        $this->renewWithFakePayment($ended->user);

        $this->assertSame('expired', $ended->fresh()->status);
        $new = $ended->user->currentSubscription();
        $this->assertSame('2026-11-26', $new->starts_on->toDateString());
        $this->assertSame('2027-11-26', $new->ends_on->toDateString());
    }

    public function test_renewing_early_starts_after_the_current_period(): void
    {
        $running = $this->subscription('2026-12-10');

        $this->renewWithFakePayment($running->user);

        $new = Subscription::where('user_id', $running->user_id)->whereKeyNot($running->id)->first();
        $this->assertSame('2026-12-11', $new->starts_on->toDateString());
        $this->assertSame('active', $running->fresh()->status);
    }

    public function test_renewing_is_not_offered_long_before_the_end(): void
    {
        $running = $this->subscription('2027-06-01');

        $this->actingAs($running->user)->get('/order/yearly')->assertRedirect('/members');
    }

    private function renewWithFakePayment(User $user): void
    {
        $this->actingAs($user)->post('/order/yearly', ['name' => 'Member', 'country' => 'BE'])->assertRedirect();
        $order = Order::where('user_id', $user->id)->latest('id')->first();

        $this->actingAs($user)->post("/orders/{$order->id}/pay");
        FakeGateway::setStatus($order->fresh()->payment_id, 'paid');
        $this->actingAs($user)->get("/orders/{$order->id}/return");

        $this->assertSame('paid', $order->fresh()->status);
    }
}
