<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_shows(): void
    {
        $this->get('/login')->assertOk()->assertSee('Forgot your password?');
    }

    public function test_a_customer_logs_in_with_a_normal_password(): void
    {
        User::create(['email' => 'jan@example.test', 'password' => 'correct-horse-battery']);

        $this->post('/login', ['email' => ' JAN@example.test ', 'password' => 'correct-horse-battery'])
            ->assertRedirect('/members');

        $this->assertAuthenticated();
    }

    public function test_a_wrong_password_is_refused(): void
    {
        User::create(['email' => 'jan@example.test', 'password' => 'correct-horse-battery']);

        $this->post('/login', ['email' => 'jan@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_an_old_md5_password_works_once_and_is_upgraded_to_bcrypt(): void
    {
        $user = User::create(['email' => 'old@example.test', 'legacy_md5' => md5('summer2019')]);

        $this->post('/login', ['email' => 'old@example.test', 'password' => 'summer2019'])->assertRedirect('/members');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNull($user->legacy_md5);
        $this->assertTrue(Hash::check('summer2019', $user->password));
        $this->assertStringStartsWith('$2y$', $user->password);
    }

    public function test_a_wrong_password_does_not_touch_the_old_hash(): void
    {
        $user = User::create(['email' => 'old@example.test', 'legacy_md5' => md5('summer2019')]);

        $this->post('/login', ['email' => 'old@example.test', 'password' => 'winter2019']);

        $this->assertGuest();
        $this->assertSame(md5('summer2019'), $user->fresh()->legacy_md5);
        $this->assertNull($user->fresh()->password);
    }

    public function test_register_stores_the_email_in_lowercase(): void
    {
        $this->post('/register', [
            'name' => 'Nieuwe Klant', 'email' => ' New@Example.test ',
            'password' => 'a-strong-pass-123', 'password_confirmation' => 'a-strong-pass-123',
        ])->assertRedirect('/members');

        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'is_admin' => false]);
    }

    public function test_register_with_an_existing_email_points_to_login(): void
    {
        User::create(['email' => 'old@example.test', 'legacy_md5' => md5('x')]);

        $this->post('/register', [
            'name' => 'Old', 'email' => 'OLD@example.test',
            'password' => 'a-strong-pass-123', 'password_confirmation' => 'a-strong-pass-123',
        ])->assertSessionHasErrors(['email' => 'This email already has an account. Log in with your old password or use "Forgot your password?".']);
    }

    public function test_forgot_password_sends_a_reset_link(): void
    {
        Notification::fake();
        $user = User::create(['email' => 'old@example.test', 'legacy_md5' => md5('x')]);

        $this->post('/forgot-password', ['email' => 'old@example.test'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_resetting_the_password_removes_the_old_md5_hash(): void
    {
        $user = User::create(['email' => 'old@example.test', 'legacy_md5' => md5('x')]);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'old@example.test',
            'password' => 'brand-new-pass-1', 'password_confirmation' => 'brand-new-pass-1',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertNull($user->legacy_md5);
        $this->assertTrue(Hash::check('brand-new-pass-1', $user->password));
    }

    public function test_logging_in_is_rate_limited(): void
    {
        User::create(['email' => 'jan@example.test', 'password' => 'correct-horse-battery']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'jan@example.test', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'jan@example.test', 'password' => 'correct-horse-battery'])->assertStatus(429);
        $this->assertGuest();
    }
}
