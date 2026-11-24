<?php

namespace App\Mcp\Tools;

use App\Models\Course;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Search the course catalogue by words in the title, level and status. Returns at most 25 courses with video count, duration, price and page link. Without filters it lists live courses.')]
#[IsReadOnly]
#[IsIdempotent]
class SearchCourses extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'in:beginner,intermediate,advanced'],
            'status' => ['nullable', 'in:live,draft,retired,any'],
        ]);

        $status = $validated['status'] ?? 'live';

        $query = Course::withCount('videos')
            ->when($status !== 'any', fn ($q) => $q->where('status', $status))
            ->when($validated['level'] ?? null, fn ($q, $level) => $q->where('level', $level))
            ->when($validated['query'] ?? null, fn ($q, $words) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $words).'%'))
            ->orderBy('title');

        $total = (clone $query)->count();
        $courses = $query->take(25)->get();

        return Response::structured([
            'total_found' => $total,
            'shown' => $courses->count(),
            'courses' => $courses->map(fn (Course $course) => [
                'title' => $course->title,
                'status' => $course->status,
                'level' => $course->level ?? 'unknown',
                'videos' => $course->videos_count,
                'duration' => $course->durationLabel() ?? 'unknown',
                'single_price_excl_vat' => $course->priceLabel() ?? 'subscription only',
                'published_on' => $course->published_on?->toDateString(),
                'url' => $course->isLive() ? route('courses.show', $course) : null,
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words in the course title, for example "webhooks".'),
            'level' => $schema->string()->enum(['beginner', 'intermediate', 'advanced'])->description('Only this level.'),
            'status' => $schema->string()->enum(['live', 'draft', 'retired', 'any'])->description('Default live.'),
        ];
    }
}
