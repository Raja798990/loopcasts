@extends('layouts.app')

@section('title', $video->title)

@section('content')
    <p class="meta"><a href="{{ route('courses.show', $course) }}">&larr; {{ $course->title }}</a></p>
    <h1>{{ $video->title }}</h1>

    {{-- The export has test ids, so a placeholder stands in for the Vimeo player.
         With real ids this becomes: <iframe src="https://player.vimeo.com/video/{{ $video->vimeo_id }}" ...> --}}
    <div class="player" role="img" aria-label="Video player">
        <span>&#9654;</span>
        <p>Vimeo video {{ $video->vimeo_id }} &middot; {{ intdiv($video->duration_seconds, 60) }}:{{ str_pad($video->duration_seconds % 60, 2, '0', STR_PAD_LEFT) }}</p>
    </div>

    <p class="pager">
        @if ($previous)
            <a href="{{ route('members.watch', [$course, $previous]) }}">&larr; {{ $previous->title }}</a>
        @endif
        @if ($next)
            <a class="next" href="{{ route('members.watch', [$course, $next]) }}">{{ $next->title }} &rarr;</a>
        @endif
    </p>
@endsection
