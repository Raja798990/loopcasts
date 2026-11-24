<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CoursePagesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function makeCourse(array $attributes = []): Course
    {
        $this->n++;

        return Course::create(array_merge([
            'title' => "Course {$this->n}",
            'slug' => "course-{$this->n}",
            'level' => 'beginner',
            'duration_minutes' => 80,
            'status' => 'live',
            'published_on' => '2026-01-15',
            'single_price_cents' => 3900,
        ], $attributes));
    }

    public function test_it_lists_live_courses_and_hides_draft_and_retired_ones(): void
    {
        $this->makeCourse(['title' => 'Mollie payments']);
        $this->makeCourse(['title' => 'Secret draft', 'status' => 'draft']);
        $this->makeCourse(['title' => 'Old retired', 'status' => 'retired']);

        $this->get('/courses')
            ->assertOk()
            ->assertSee('Mollie payments')
            ->assertDontSee('Secret draft')
            ->assertDontSee('Old retired');
    }

    public function test_it_filters_the_list_by_level(): void
    {
        $this->makeCourse(['title' => 'Easy one', 'level' => 'beginner']);
        $this->makeCourse(['title' => 'Hard one', 'level' => 'advanced']);

        $this->get('/courses?level=advanced')
            ->assertOk()
            ->assertSee('Hard one')
            ->assertDontSee('Easy one');
    }

    public function test_it_ignores_an_unknown_level_filter(): void
    {
        $this->makeCourse(['title' => 'Easy one']);

        $this->get('/courses?level=expert')->assertOk()->assertSee('Easy one');
    }

    public function test_it_shows_a_course_page_with_its_videos_in_order(): void
    {
        $course = $this->makeCourse(['title' => 'Webhooks from zero', 'slug' => 'webhooks-from-zero']);
        Video::create(['course_id' => $course->id, 'vimeo_id' => 2, 'title' => 'Second video', 'position' => 2, 'duration_seconds' => 125]);
        Video::create(['course_id' => $course->id, 'vimeo_id' => 1, 'title' => 'First video', 'position' => 1, 'duration_seconds' => 59]);

        $this->get('/courses/webhooks-from-zero')
            ->assertOk()
            ->assertSee('Webhooks from zero')
            ->assertSeeInOrder(['First video', '0:59', 'Second video', '2:05'])
            ->assertSee('1 h 20 min')
            ->assertSee('€ 39');
    }

    #[TestWith(['draft'])]
    #[TestWith(['retired'])]
    public function test_it_returns_404_for_a_hidden_course(string $status): void
    {
        $this->makeCourse(['slug' => 'hidden', 'status' => $status]);

        $this->get('/courses/hidden')->assertNotFound();
    }

    public function test_it_shows_unknown_level_and_subscription_only_when_data_is_missing(): void
    {
        $this->makeCourse(['slug' => 'no-data', 'level' => null, 'single_price_cents' => null, 'duration_minutes' => null]);

        $this->get('/courses/no-data')
            ->assertOk()
            ->assertSee('level unknown')
            ->assertSee('only available with a subscription');
    }

    public function test_it_shows_the_new_title_after_it_changes_in_the_database(): void
    {
        $course = $this->makeCourse(['title' => 'Old title', 'slug' => 'renamed']);
        $course->update(['title' => 'New title']);

        $this->get('/courses/renamed')->assertSee('New title')->assertDontSee('Old title');
    }

    public function test_old_static_html_links_redirect_to_the_new_pages(): void
    {
        $this->makeCourse(['slug' => 'mollie-payments']);

        $this->get('/courses/mollie-payments.html')->assertStatus(301)->assertRedirect('/courses/mollie-payments');
        $this->get('/courses.html')->assertStatus(301)->assertRedirect('/courses');
    }

    public function test_the_home_page_counts_only_live_courses(): void
    {
        $this->makeCourse();
        $this->makeCourse();
        $this->makeCourse(['status' => 'draft']);

        $this->get('/')->assertOk()->assertSee('2 courses about')->assertSee('0 videos · 1 h 20 min');
    }
}
