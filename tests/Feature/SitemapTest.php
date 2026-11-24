<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $slug, string $status): Course
    {
        return Course::create([
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'level' => 'beginner',
            'status' => $status,
            'single_price_cents' => 3900,
        ]);
    }

    public function test_it_lists_live_courses_and_leaves_out_the_rest(): void
    {
        $this->course('live-one', 'live');
        $this->course('draft-one', 'draft');
        $this->course('retired-one', 'retired');

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/courses/live-one', false)
            ->assertDontSee('draft-one', false)
            ->assertDontSee('retired-one', false);

        $this->assertNotFalse(simplexml_load_string($response->getContent()));
    }

    public function test_a_new_live_course_appears_without_manual_edits(): void
    {
        $this->get('/sitemap.xml')->assertDontSee('brand-new', false);

        $this->course('brand-new', 'live');

        $this->get('/sitemap.xml')->assertSee('/courses/brand-new', false);
    }
}
