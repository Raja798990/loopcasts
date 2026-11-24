<?php

namespace Tests\Feature\Mcp;

use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

abstract class McpTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24');
        $this->seed(ProductSeeder::class);
    }

    protected function product(string $code): Product
    {
        return Product::where('code', $code)->firstOrFail();
    }

    protected function customer(string $email, array $attributes = []): User
    {
        return User::create(array_merge(['email' => $email, 'name' => 'Test Customer', 'country' => 'BE'], $attributes));
    }

    protected function subscription(User $user, string $code, ?string $endsOn, string $status = 'active'): Subscription
    {
        return Subscription::create([
            'user_id' => $user->id,
            'product_id' => $this->product($code)->id,
            'starts_on' => '2026-01-01',
            'ends_on' => $endsOn,
            'status' => $status,
        ]);
    }

    protected function order(User $user, string $code, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $user->id,
            'product_id' => $this->product($code)->id,
            'country' => 'BE',
            'price_excl_cents' => $this->product($code)->price_cents,
            'status' => 'paid',
            'ordered_on' => '2026-03-01',
        ], $attributes));
    }

    protected function course(string $title, array $attributes = []): Course
    {
        return Course::create(array_merge([
            'title' => $title,
            'slug' => str($title)->slug(),
            'level' => 'beginner',
            'status' => 'live',
            'single_price_cents' => 3900,
        ], $attributes));
    }
}
