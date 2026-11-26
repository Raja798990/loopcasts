@extends('layouts.app')

@section('title', 'Admin · Courses')

@section('content')
    @include('admin._nav')

    <h1>Courses</h1>
    <p class="lead">{{ $attentionCount }} {{ Str::plural('course', $attentionCount) }} still {{ $attentionCount === 1 ? 'needs' : 'need' }} data. Changes show on the website immediately.</p>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    <nav class="filters" aria-label="Filter courses">
        @foreach ($filters as $option)
            <a href="{{ route('admin.courses.index', ['filter' => $option]) }}" class="{{ $filter === $option ? 'active' : '' }}">
                {{ $option === 'attention' ? "Needs attention ({$attentionCount})" : ucfirst($option) }}
            </a>
        @endforeach
    </nav>

    @if ($courses->isEmpty())
        <p class="empty">Nothing here. {{ $filter === 'attention' ? 'All course data is complete.' : '' }}</p>
    @else
        <table class="admin-table">
            <thead>
                <tr><th>Title</th><th>Status</th><th>Level</th><th>Duration</th><th>Price</th><th>Videos</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($courses as $course)
                    <tr>
                        <td>{{ $course->title }}</td>
                        <td>{{ $course->status }}</td>
                        <td class="{{ $course->level ? '' : 'missing' }}">{{ $course->level ?? 'missing' }}</td>
                        <td class="{{ $course->durationLabel() ? '' : 'missing' }}">{{ $course->durationLabel() ?? 'missing' }}</td>
                        <td class="{{ $course->priceLabel() ? '' : 'missing' }}">{{ $course->priceLabel() ?? 'subscription only' }}</td>
                        <td>{{ $course->videos_count }}</td>
                        <td><a href="{{ route('admin.courses.edit', [$course, 'back' => $filter]) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
