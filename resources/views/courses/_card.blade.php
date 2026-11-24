<a class="card" href="{{ route('courses.show', $course) }}">
    @if ($course->level)
        <span class="badge">{{ $course->level }}</span>
    @else
        <span class="badge unknown">level unknown</span>
    @endif
    <h2>{{ $course->title }}</h2>
    <div class="meta">
        {{ collect([
            isset($course->videos_count) ? $course->videos_count.' '.Str::plural('video', $course->videos_count) : null,
            $course->durationLabel(),
            $course->priceLabel() ?? 'subscription only',
        ])->filter()->implode(' · ') }}
    </div>
</a>
