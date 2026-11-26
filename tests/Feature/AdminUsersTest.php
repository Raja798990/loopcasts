<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create(['email' => 'staff@example.test', 'name' => 'Staff', 'password' => 'a-long-password']);
        $user->is_admin = true;
        $user->save();

        return $user;
    }

    public function test_customers_are_refused(): void
    {
        $customer = User::create(['email' => 'customer@example.test', 'password' => 'a-long-password']);

        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
    }

    public function test_staff_search_by_email_name_or_company(): void
    {
        User::create(['email' => 'femke@brouwer-labs.example', 'company' => 'Brouwer Labs BV']);
        User::create(['email' => 'someone@else.example', 'name' => 'Someone Else']);

        $this->actingAs($this->admin())->get('/admin/users?q=brouwer')
            ->assertOk()
            ->assertSee('femke@brouwer-labs.example')
            ->assertDontSee('someone@else.example');
    }

    public function test_the_detail_page_shows_the_subscription(): void
    {
        Carbon::setTestNow('2026-11-26');
        $this->seed(ProductSeeder::class);
        $customer = User::create(['email' => 'member@example.test']);
        Subscription::create([
            'user_id' => $customer->id, 'product_id' => Product::where('code', 'yearly')->value('id'),
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active',
        ]);

        $this->actingAs($this->admin())->get("/admin/users/{$customer->id}")
            ->assertOk()
            ->assertSee('member@example.test')
            ->assertSee('until 31 December 2026');
    }
}
