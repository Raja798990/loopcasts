@extends('layouts.app')

@section('title', 'My courses')

@section('content')
    <h1>My courses</h1>

    @if ($subscription?->isPendingRemoval())
        <p class="notice">
            Your {{ strtolower($subscription->product->name) }} ended on {{ $subscription->ends_on->format('j F Y') }}.
            You can still watch for a short while. <a href="{{ route('orders.create', $subscription->product) }}">Renew now</a>
        </p>
    @endif

    @if ($subscription)
        <p class="lead">
            {{ $subscription->product->name }}:
            all {{ $courses->count() }} courses,
            {{ $subscription->ends_on ? 'until '.$subscription->ends_on->format('j F Y') : 'runs until you cancel' }}.
        </p>
    @elseif ($courses->isNotEmpty())
        <p class="lead">You bought {{ $courses->count() }} {{ Str::plural('course', $courses->count()) }} on {{ $courses->count() === 1 ? 'its' : 'their' }} own.</p>
    @else
        <p class="lead">You don't have access to any course yet.</p>
        <p><a class="button" href="{{ route('courses.index') }}">Browse the courses</a></p>
    @endif

    @if ($courses->isNotEmpty())
        <div class="grid">
            @foreach ($courses as $course)
                @include('courses._card')
            @endforeach
        </div>
    @endif
@endsection
