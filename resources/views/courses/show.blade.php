@extends('layouts.app')

@section('title', $course->title)
@section('description', "{$course->title}: a LoopCasts video course with {$course->videos->count()} videos.")

@section('content')
    <p class="meta"><a href="{{ route('courses.index') }}">&larr; All courses</a></p>

    @if (session('access'))
        <p class="errors">{{ session('access') }}</p>
    @endif

    <div class="course-layout">
        <div>
            <div class="course-head">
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

            <h2>Videos</h2>
            @if ($course->videos->isEmpty())
                <p class="empty">Videos for this course are coming soon.</p>
            @else
                <ol class="videos">
                    @foreach ($course->videos as $video)
                        <li>
                            <span class="nr">{{ $video->position }}</span>
                            <span class="title">
                                @if ($canWatch)
                                    <a href="{{ route('members.watch', [$course, $video]) }}">{{ $video->title }}</a>
                                @else
                                    {{ $video->title }}
                                @endif
                            </span>
                            <span class="time">{{ intdiv($video->duration_seconds, 60) }}:{{ str_pad($video->duration_seconds % 60, 2, '0', STR_PAD_LEFT) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <aside class="buy" aria-label="Access to this course">
            @if ($canWatch)
                <div class="price">You have access</div>
                <p class="meta">Pick a video to start watching.</p>
            @elseif ($course->priceLabel())
                <div class="price">{{ $course->priceLabel() }}</div>
                <p class="meta">excl. VAT &middot; or included in every subscription</p>
            @else
                <div class="price">Subscription</div>
                <p class="meta">This course is only available with a subscription.</p>
            @endif

            @unless ($canWatch)
                @if ($course->priceLabel())
                    <a class="button" href="{{ route('orders.create', ['product' => 'single', 'course' => $course->slug]) }}">Buy this course</a>
                @endif
                <a class="button secondary" href="{{ route('pricing') }}">See subscriptions</a>
                @guest
                    <p class="meta">Already a member? <a href="{{ route('login') }}">Log in</a></p>
                @endguest
            @endunless
        </aside>
    </div>
@endsection
