<?php

namespace Tests\Feature;

use App\Mail\AccessReady;
use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Payments\FakeGateway;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-24 10:00:00');
        Mail::fake();
        $this->seed(ProductSeeder::class);
        $this->user = User::create(['email' => 'buyer@example.test', 'name' => 'Buyer', 'password' => 'correct-horse-battery']);
    }

    private function order(array $form = [], string $product = 'yearly'): Order
    {
        $this->actingAs($this->user)->post("/order/{$product}", array_merge(['name' => 'Buyer', 'country' => 'BE'], $form));

        return Order::latest('id')->firstOrFail();
    }

    /** Go to the (fake) checkout, choose a result, come back. */
    private function payAndReturn(Order $order, string $result): Order
    {
        $this->actingAs($this->user)->post("/orders/{$order->id}/pay")->assertRedirectContains('/fake-checkout/');
        $order->refresh();
        FakeGateway::setStatus($order->payment_id, $result);
        $this->actingAs($this->user)->get("/orders/{$order->id}/return")->assertRedirect("/orders/{$order->id}");

        return $order->refresh();
    }

    public function test_the_pricing_page_lists_the_subscriptions(): void
    {
        $this->get('/pricing')->assertOk()->assertSee('Yearly subscription')->assertSee('Team licence')->assertDontSee('Single course');
    }

    public function test_guests_must_log_in_to_order(): void
    {
        $this->get('/order/yearly')->assertRedirect('/login');
    }

    public function test_a_belgian_customer_pays_21_percent(): void
    {
        $order = $this->order();

        $this->assertSame(['belgium', 21, 3129, 18029], [$order->vat_rule, $order->vat_rate, $order->vat_cents, $order->total_cents]);
        $this->actingAs($this->user)->get("/orders/{$order->id}")->assertSee('€ 180,29')->assertSee('Pay € 180,29');
    }

    public function test_a_dutch_company_with_vat_number_gets_reverse_charge(): void
    {
        $order = $this->order(['company' => 'Bakker Automatisering', 'country' => 'NL', 'vat_number' => 'nl 8612.34.567 b01']);

        $this->assertSame('reverse_charge', $order->vat_rule);
        $this->assertSame(14900, $order->total_cents);
        $this->assertSame('NL861234567B01', $order->vat_number);
        $this->actingAs($this->user)->get("/orders/{$order->id}")->assertSee('VAT reverse charged');
        $this->assertSame('Bakker Automatisering', $this->user->fresh()->company);
    }

    public function test_a_vat_number_from_another_country_is_refused(): void
    {
        $this->actingAs($this->user)
            ->post('/order/yearly', ['name' => 'Buyer', 'country' => 'NL', 'vat_number' => 'DE123456789'])
            ->assertSessionHasErrors('vat_number');

        $this->assertSame(0, Order::count());
    }

    public function test_a_customer_outside_the_eu_pays_no_vat(): void
    {
        $this->assertSame(0, $this->order(['country' => 'US'])->vat_cents);
    }

    public function test_a_paid_subscription_gives_access_an_invoice_number_and_an_email(): void
    {
        Order::create(['user_id' => $this->user->id, 'product_id' => Product::where('code', 'monthly')->value('id'), 'invoice_nr' => '2026-0283', 'country' => 'BE', 'price_excl_cents' => 1500, 'status' => 'paid', 'ordered_on' => '2026-06-30']);

        $order = $this->payAndReturn($this->order(), 'paid');

        $this->assertSame('paid', $order->status);
        $this->assertSame('2026-0284', $order->invoice_nr);
        $this->assertNotNull($order->paid_at);

        $subscription = $this->user->fresh()->currentSubscription();
        $this->assertSame('2027-11-24', $subscription->ends_on->toDateString());
        $this->assertTrue($this->user->fresh()->canWatch(Course::create(['title' => 'Any', 'slug' => 'any', 'level' => 'beginner', 'status' => 'live', 'single_price_cents' => 3900])));

        Mail::assertSent(AccessReady::class, fn ($mail) => $mail->hasTo('buyer@example.test') && $mail->order->is($order));
        $this->actingAs($this->user)->get("/orders/{$order->id}")->assertSee('your access is ready')->assertSee('2026-0284');
    }

    public function test_the_webhook_marks_the_order_paid_only_once(): void
    {
        $order = $this->order();
        $this->actingAs($this->user)->post("/orders/{$order->id}/pay");
        $order->refresh();
        FakeGateway::setStatus($order->payment_id, 'paid');

        // Mollie calls without a session or CSRF token, sometimes more than once.
        $this->app['auth']->forgetGuards();
        $this->post('/webhooks/mollie', ['id' => $order->payment_id])->assertOk();
        $this->post('/webhooks/mollie', ['id' => $order->payment_id])->assertOk();
        $this->actingAs($this->user)->get("/orders/{$order->id}/return");

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $this->user->subscriptions()->count());
        $this->assertSame(1, Order::whereNotNull('invoice_nr')->count());
        Mail::assertSentCount(1);
    }

    public function test_an_unknown_webhook_id_is_ignored(): void
    {
        $this->post('/webhooks/mollie', ['id' => 'tr_doesnotexist'])->assertOk();
    }

    public function test_a_failed_payment_gives_no_access_and_can_be_retried(): void
    {
        $order = $this->payAndReturn($this->order(), 'failed');

        $this->assertSame('failed', $order->status);
        $this->assertNull($order->invoice_nr);
        $this->assertNull($this->user->fresh()->currentSubscription());
        Mail::assertNothingSent();

        $order = $this->payAndReturn($order, 'paid');
        $this->assertSame('paid', $order->status);
    }

    public function test_a_cancelled_payment(): void
    {
        $this->assertSame('cancelled', $this->payAndReturn($this->order(), 'canceled')->status);
    }

    public function test_a_single_course_uses_the_course_price_and_unlocks_only_that_course(): void
    {
        $course = Course::create(['title' => 'Agents with memory', 'slug' => 'agents-with-memory', 'level' => 'beginner', 'status' => 'live', 'single_price_cents' => 4900]);
        $other = Course::create(['title' => 'Other', 'slug' => 'other', 'level' => 'beginner', 'status' => 'live', 'single_price_cents' => 3900]);

        $order = $this->order(['course' => 'agents-with-memory'], 'single');
        $this->assertSame(4900, $order->price_excl_cents);
        $this->assertSame(5929, $order->total_cents);

        $this->payAndReturn($order, 'paid');

        $user = $this->user->fresh();
        $this->assertTrue($user->canWatch($course));
        $this->assertFalse($user->canWatch($other));
        $this->assertSame(0, $user->subscriptions()->count());

        $this->actingAs($user)->get('/order/single?course=agents-with-memory')->assertRedirect('/courses/agents-with-memory');
    }

    public function test_a_course_without_single_price_cannot_be_bought_alone(): void
    {
        Course::create(['title' => 'Sub only', 'slug' => 'sub-only', 'level' => 'beginner', 'status' => 'live', 'single_price_cents' => null]);

        $this->actingAs($this->user)->get('/order/single?course=sub-only')->assertNotFound();
        $this->actingAs($this->user)->get('/order/single?course=does-not-exist')->assertNotFound();
    }

    public function test_someone_with_a_subscription_is_not_asked_to_pay_again(): void
    {
        $this->payAndReturn($this->order(), 'paid');

        $this->actingAs($this->user)->get('/order/monthly')->assertRedirect('/members');
    }

    public function test_nobody_can_open_another_customers_order(): void
    {
        $order = $this->order();
        $other = User::create(['email' => 'other@example.test', 'password' => 'correct-horse-battery']);

        $this->actingAs($other)->get("/orders/{$order->id}")->assertNotFound();
        $this->actingAs($other)->post("/orders/{$order->id}/pay")->assertNotFound();
    }

    public function test_invoice_numbers_follow_each_other_without_gaps(): void
    {
        $first = $this->payAndReturn($this->order(), 'paid');

        $second = User::create(['email' => 'second@example.test', 'password' => 'correct-horse-battery']);
        $this->user = $second;
        $failed = $this->payAndReturn($this->order(), 'failed');
        $paid = $this->payAndReturn($failed, 'paid');

        $this->assertSame('2026-0001', $first->invoice_nr);
        $this->assertSame('2026-0002', $paid->invoice_nr);
    }

    public function test_recalculate_vat_fills_imported_orders_once(): void
    {
        $productId = Product::where('code', 'yearly')->value('id');
        $be = Order::create(['user_id' => $this->user->id, 'product_id' => $productId, 'country' => 'BE', 'price_excl_cents' => 14900, 'status' => 'paid', 'ordered_on' => '2026-01-09']);
        $nl = Order::create(['user_id' => $this->user->id, 'product_id' => $productId, 'country' => 'NL', 'vat_number' => 'NL861234567B01', 'price_excl_cents' => 14900, 'status' => 'paid', 'ordered_on' => '2026-01-16']);

        $this->artisan('orders:recalculate-vat')->expectsOutputToContain('2 orders updated')->assertSuccessful();
        $this->artisan('orders:recalculate-vat')->expectsOutputToContain('Nothing to do')->assertSuccessful();

        $this->assertSame(18029, $be->fresh()->total_cents);
        $this->assertSame('reverse_charge', $nl->fresh()->vat_rule);
        $this->assertSame(14900, $nl->fresh()->total_cents);
    }
}
