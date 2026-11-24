@extends('layouts.app')

@section('title', 'All courses')
@section('description', 'All LoopCasts video courses about automation, n8n, APIs and AI.')

@section('content')
    <h1>All courses</h1>
    <p class="lead">{{ $courses->count() }} {{ Str::plural('course', $courses->count()) }}{{ $level ? " at {$level} level" : '' }}. Prices excl. VAT.</p>

    <nav class="filters" aria-label="Filter by level">
        <a href="{{ route('courses.index') }}" class="{{ $level ? '' : 'active' }}">All levels</a>
        @foreach ($levels as $option)
            <a href="{{ route('courses.index', ['level' => $option]) }}" class="{{ $level === $option ? 'active' : '' }}">{{ ucfirst($option) }}</a>
        @endforeach
    </nav>

    @if ($courses->isEmpty())
        <p class="empty">No courses found.</p>
    @else
        <div class="grid">
            @foreach ($courses as $course)
                @include('courses._card')
            @endforeach
        </div>
    @endif
@endsection
