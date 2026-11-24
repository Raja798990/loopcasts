@extends('layouts.app')

@section('title', $course->title)
@section('description', "{$course->title}: a LoopCasts video course with {$course->videos->count()} videos.")

@section('content')
    <p class="meta"><a href="{{ route('courses.index') }}">&larr; All courses</a></p>

    <div class="course-head">
        <div>
            @if ($course->level)
                <span class="badge">{{ $course->level }}</span>
            @else
                <span class="badge unknown">level unknown</span>
            @endif
            <h1>{{ $course->title }}</h1>
            <p class="meta">
                {{ $course->videos->count() }} {{ Str::plural('video', $course->videos->count()) }}
                @if ($course->durationLabel())
                    &middot; {{ $course->durationLabel() }}
                @endif
                @if ($course->published_on)
                    &middot; published {{ $course->published_on->format('j F Y') }}
                @endif
            </p>
        </div>

        <div class="buy">
            @if ($course->priceLabel())
                <div class="price">{{ $course->priceLabel() }}</div>
                <p class="meta">excl. VAT, or included in every subscription</p>
            @else
                <div class="price">Subscription</div>
                <p class="meta">This course is only available with a subscription.</p>
            @endif
            <span class="button disabled" title="Online ordering comes in the next release">Order online &mdash; soon</span>
        </div>
    </div>

    <h2>Videos</h2>
    @if ($course->videos->isEmpty())
        <p class="empty">Videos for this course are coming soon.</p>
    @else
        <ol class="videos">
            @foreach ($course->videos as $video)
                <li>
                    <span class="nr">{{ $video->position }}</span>
                    <span class="title">{{ $video->title }}</span>
                    <span class="time">{{ intdiv($video->duration_seconds, 60) }}:{{ str_pad($video->duration_seconds % 60, 2, '0', STR_PAD_LEFT) }}</span>
                </li>
            @endforeach
        </ol>
    @endif
@endsection
