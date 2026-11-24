@extends('layouts.app')

@section('title', 'Edit '.$course->title)

@section('content')
    <p class="meta"><a href="{{ route('admin.courses.index', ['filter' => request('back', 'attention')]) }}">&larr; Back to courses</a></p>
    <h1>{{ $course->title }}</h1>
    <p class="lead">
        Page: @if ($course->isLive())<a href="{{ route('courses.show', $course) }}">/courses/{{ $course->slug }}</a>@else not public ({{ $course->status }}) @endif
        &middot; The web address (slug) stays the same, so old links keep working.
    </p>

    @if ($errors->any())
        <div class="errors">
            <strong>Please fix:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form" method="POST" action="{{ route('admin.courses.update', [$course, 'back' => request('back', 'attention')]) }}">
        @csrf
        @method('PUT')

        <label>Title
            <input type="text" name="title" value="{{ old('title', $course->title) }}" required maxlength="255">
        </label>

        <label>Level
            <select name="level">
                <option value="">— unknown —</option>
                @foreach (['beginner', 'intermediate', 'advanced'] as $level)
                    <option value="{{ $level }}" @selected(old('level', $course->level) === $level)>{{ ucfirst($level) }}</option>
                @endforeach
            </select>
        </label>

        <label>Status
            <select name="status">
                @foreach (['draft' => 'Draft (hidden)', 'live' => 'Live (on the website)', 'retired' => 'Retired (hidden)'] as $value => $text)
                    <option value="{{ $value }}" @selected(old('status', $course->status) === $value)>{{ $text }}</option>
                @endforeach
            </select>
        </label>

        <label>Duration in minutes
            <input type="number" name="duration_minutes" min="1" max="6000" value="{{ old('duration_minutes', $course->duration_minutes) }}">
        </label>

        <label>Single price in euro, excl. VAT <span class="meta">(empty = only with a subscription)</span>
            <input type="text" name="price" inputmode="decimal" placeholder="39" value="{{ old('price', $course->single_price_cents === null ? '' : rtrim(rtrim(number_format($course->single_price_cents / 100, 2, ',', ''), '0'), ',')) }}">
        </label>

        <label>Published on
            <input type="date" name="published_on" value="{{ old('published_on', $course->published_on?->toDateString()) }}">
        </label>

        <button class="button" type="submit">Save</button>
    </form>
@endsection
