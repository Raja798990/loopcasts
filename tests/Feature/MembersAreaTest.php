<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MembersAreaTest extends TestCase
{
    use RefreshDatabase;

    private Course $mollie;

    private Course $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-24');
        $this->seed(ProductSeeder::class);

        $this->mollie = $this->course('Mollie payments', 1);
        $this->stripe = $this->course('Stripe webhooks', 10);
    }

    private function course(string $title, int $firstVimeoId): Course
    {
        $course = Course::create(['title' => $title, 'slug' => str($title)->slug(), 'level' => 'intermediate', 'status' => 'live', 'single_price_cents' => 3900]);
        foreach ([1, 2] as $position) {
            Video::create(['course_id' => $course->id, 'vimeo_id' => $firstVimeoId + $position, 'title' => "{$title} — 0{$position}", 'position' => $position, 'duration_seconds' => 300]);
        }

        return $course;
    }

    private function customer(): User
    {
        return User::create(['email' => 'member@example.test', 'password' => 'correct-horse-battery']);
    }

    private function subscribe(User $user, ?string $endsOn): void
    {
        Subscription::create(['user_id' => $user->id, 'product_id' => Product::where('code', 'yearly')->value('id'), 'starts_on' => '2026-01-01', 'ends_on' => $endsOn, 'status' => 'active']);
    }

    private function buy(User $user, Course $course, string $status = 'paid'): void
    {
        Order::create(['user_id' => $user->id, 'product_id' => Product::where('code', 'single')->value('id'), 'course_id' => $course->id, 'country' => 'BE', 'price_excl_cents' => 3900, 'status' => $status, 'ordered_on' => '2026-03-01']);
    }

    private function watchUrl(Course $course, int $position = 1): string
    {
        return "/courses/{$course->slug}/videos/".$course->videos()->where('position', $position)->value('id');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get($this->watchUrl($this->mollie))->assertRedirect('/login');
        $this->get('/members')->assertRedirect('/login');
    }

    public function test_a_customer_without_access_is_sent_to_the_course_page(): void
    {
        $this->actingAs($this->customer())
            ->get($this->watchUrl($this->mollie))
            ->assertRedirect('/courses/mollie-payments')
            ->assertSessionHas('access');
    }

    public function test_an_ended_subscription_gives_no_access(): void
    {
        $user = $this->customer();
        $this->subscribe($user, '2026-06-30');

        $this->actingAs($user)->get($this->watchUrl($this->mollie))->assertRedirect('/courses/mollie-payments');
    }

    public function test_a_running_subscription_opens_every_course(): void
    {
        $user = $this->customer();
        $this->subscribe($user, '2027-01-31');

        $this->actingAs($user)->get($this->watchUrl($this->mollie))->assertOk()->assertSee('Mollie payments — 01');
        $this->actingAs($user)->get($this->watchUrl($this->stripe, 2))->assertOk()->assertSee('Stripe webhooks — 01');
    }

    public function test_a_single_course_opens_only_that_course(): void
    {
        $user = $this->customer();
        $this->buy($user, $this->mollie);
        $this->buy($user, $this->stripe, 'pending');

        $this->actingAs($user)->get($this->watchUrl($this->mollie))->assertOk();
        $this->actingAs($user)->get($this->watchUrl($this->stripe))->assertRedirect('/courses/stripe-webhooks');
    }

    public function test_a_video_from_another_course_is_not_found(): void
    {
        $user = $this->customer();
        $this->subscribe($user, null);
        $stripeVideo = $this->stripe->videos()->value('id');

        $this->actingAs($user)->get("/courses/mollie-payments/videos/{$stripeVideo}")->assertNotFound();
    }

    public function test_the_course_page_links_the_videos_only_with_access(): void
    {
        $this->get('/courses/mollie-payments')->assertDontSee('/videos/', false)->assertSee('Log in');

        $user = $this->customer();
        $this->buy($user, $this->mollie);

        $this->actingAs($user)->get('/courses/mollie-payments')->assertSee('You have access')->assertSee('/videos/', false);
    }

    public function test_my_courses_lists_what_the_customer_can_watch(): void
    {
        $user = $this->customer();
        $this->buy($user, $this->mollie);

        $this->actingAs($user)->get('/members')->assertOk()->assertSee('Mollie payments')->assertDontSee('Stripe webhooks');

        $this->subscribe($user, null);
        $this->actingAs($user)->get('/members')->assertSee('Stripe webhooks')->assertSee('runs until you cancel');
    }
}
