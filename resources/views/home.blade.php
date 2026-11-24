@extends('layouts.app')

@section('title', 'Learn automation')
@section('description', 'Video courses about n8n, APIs, webhooks and AI agents.')

@section('content')
    <section class="hero">
        <h1>Learn automation. Stop doing boring work.</h1>
        <p class="lead">{{ $liveCount }} {{ Str::plural('course', $liveCount) }} about n8n, APIs, webhooks and AI agents.</p>
        <div class="actions">
            <a class="button" href="{{ route('courses.index') }}">Browse all courses</a>
            <a class="button secondary" href="{{ route('pricing') }}">See pricing</a>
        </div>
    </section>

    @if ($latest->isNotEmpty())
        <h2>Newest courses</h2>
        <div class="grid">
            @foreach ($latest as $course)
                @include('courses._card')
            @endforeach
        </div>
    @endif
@endsection
