<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Jan Cools', 'email' => 'jan@example.test', 'password' => 'correct-horse-battery',
        ], $attributes));
    }

    public function test_guests_must_log_in(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_the_page_shows_details_and_invoices(): void
    {
        $this->seed(ProductSeeder::class);
        $user = $this->customer();
        Order::create([
            'user_id' => $user->id, 'product_id' => Product::where('code', 'yearly')->value('id'),
            'invoice_nr' => '2026-0290', 'country' => 'BE', 'price_excl_cents' => 14900,
            'vat_rate' => 21, 'vat_cents' => 3129, 'total_cents' => 18029, 'status' => 'paid', 'ordered_on' => '2026-11-20',
        ]);

        $this->actingAs($user)->get('/account')
            ->assertOk()
            ->assertSee('jan@example.test')
            ->assertSee('2026-0290')
            ->assertSee('€ 180,29');
    }

    public function test_a_customer_updates_their_details(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/account', [
            'name' => 'Jan Cools', 'email' => '  Jan.New@Example.TEST ', 'company' => 'Cools BV',
            'country' => 'BE', 'vat_number' => 'be 0123.456.789',
        ])->assertRedirect('/account');

        $user->refresh();
        $this->assertSame('jan.new@example.test', $user->email);
        $this->assertSame('Cools BV', $user->company);
        $this->assertSame('BE0123456789', $user->vat_number);
    }

    public function test_an_email_of_another_account_is_refused(): void
    {
        $this->customer(['email' => 'taken@example.test']);
        $user = $this->customer(['email' => 'me@example.test']);

        $this->actingAs($user)->put('/account', ['name' => 'Me', 'email' => 'TAKEN@example.test'])
            ->assertSessionHasErrors('email');

        $this->assertSame('me@example.test', $user->fresh()->email);
    }

    public function test_a_vat_number_must_match_the_country(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/account', [
            'name' => 'Jan', 'email' => 'jan@example.test', 'country' => 'NL', 'vat_number' => 'BE0123456789',
        ])->assertSessionHasErrors('vat_number');
    }

    public function test_the_password_changes_only_with_the_current_password(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'wrong-password', 'password' => 'a-brand-new-pass', 'password_confirmation' => 'a-brand-new-pass',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'correct-horse-battery', 'password' => 'a-brand-new-pass', 'password_confirmation' => 'a-brand-new-pass',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('a-brand-new-pass', $user->fresh()->password));
    }

    public function test_staff_rights_cannot_be_given_through_the_account_form(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/account', ['name' => 'Jan', 'email' => 'jan@example.test', 'is_admin' => 1]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }
}
