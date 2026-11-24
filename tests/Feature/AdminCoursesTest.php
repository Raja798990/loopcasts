<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCoursesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create(['email' => 'staff@example.test', 'name' => 'Staff', 'password' => 'a-long-password']);
        $user->is_admin = true;
        $user->save();

        return $user;
    }

    private function course(array $attributes = []): Course
    {
        return Course::create(array_merge([
            'title' => 'Testing workflows', 'slug' => 'testing-workflows', 'level' => null,
            'duration_minutes' => 217, 'status' => 'live', 'single_price_cents' => 3900,
        ], $attributes));
    }

    public function test_guests_must_log_in(): void
    {
        $this->get('/admin/courses')->assertRedirect('/login');
    }

    public function test_customers_are_refused(): void
    {
        $customer = User::create(['email' => 'customer@example.test', 'password' => 'a-long-password']);

        $this->actingAs($customer)->get('/admin/courses')->assertForbidden();
    }

    public function test_is_admin_cannot_be_set_through_mass_assignment(): void
    {
        $user = User::create(['email' => 'sneaky@example.test', 'is_admin' => true]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    public function test_the_list_shows_courses_with_missing_data_first(): void
    {
        $this->course(['title' => 'No level here']);
        $this->course(['title' => 'Complete course', 'slug' => 'complete', 'level' => 'beginner']);

        $this->actingAs($this->admin())->get('/admin/courses')
            ->assertOk()
            ->assertSee('No level here')
            ->assertDontSee('Complete course')
            ->assertSee('Needs attention (1)');
    }

    public function test_an_admin_can_fill_in_the_level_and_the_website_follows(): void
    {
        $course = $this->course();

        $this->actingAs($this->admin())
            ->put("/admin/courses/{$course->id}", [
                'title' => 'Testing workflows', 'level' => 'intermediate', 'status' => 'live',
                'duration_minutes' => 217, 'price' => '39,50', 'published_on' => '2026-02-01',
            ])
            ->assertRedirect('/admin/courses?filter=attention')
            ->assertSessionHas('status');

        $course->refresh();
        $this->assertSame('intermediate', $course->level);
        $this->assertSame(3950, $course->single_price_cents);
        $this->assertSame('testing-workflows', $course->slug);

        $this->get('/courses/testing-workflows')->assertSee('intermediate')->assertDontSee('level unknown');
        $this->get('/courses?level=intermediate')->assertSee('Testing workflows');
    }

    public function test_an_empty_price_means_subscription_only(): void
    {
        $course = $this->course(['level' => 'beginner']);

        $this->actingAs($this->admin())->put("/admin/courses/{$course->id}", [
            'title' => 'Testing workflows', 'level' => 'beginner', 'status' => 'live', 'price' => '',
        ]);

        $this->assertNull($course->fresh()->single_price_cents);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $course = $this->course();

        $this->actingAs($this->admin())
            ->from("/admin/courses/{$course->id}/edit")
            ->put("/admin/courses/{$course->id}", [
                'title' => '', 'level' => 'expert', 'status' => 'gone', 'price' => 'free',
            ])
            ->assertSessionHasErrors(['title', 'level', 'status', 'price']);

        $this->assertNull($course->fresh()->level);
    }

    public function test_make_admin_command_creates_a_staff_account(): void
    {
        $this->artisan('loopcasts:make-admin', ['email' => 'Boss@Example.test'])
            ->expectsQuestion('Password (min. 12 characters)', 'correct-horse-battery')
            ->expectsQuestion('Repeat password', 'correct-horse-battery')
            ->assertSuccessful();

        $user = User::where('email', 'boss@example.test')->first();
        $this->assertTrue($user->is_admin);
        $this->assertNotSame('correct-horse-battery', $user->password);
    }

    public function test_make_admin_refuses_a_short_password(): void
    {
        $this->artisan('loopcasts:make-admin', ['email' => 'boss@example.test'])
            ->expectsQuestion('Password (min. 12 characters)', 'short')
            ->expectsQuestion('Repeat password', 'short')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'boss@example.test']);
    }
}
