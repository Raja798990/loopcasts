@extends('layouts.app')

@section('title', 'Unsubscribe')

@section('content')
    <h1>Unsubscribe from LoopCasts weekly</h1>

    @if ($subscriber->unsubscribed_at)
        <p class="lead">{{ $subscriber->email }} is already unsubscribed. You get no more newsletters.</p>
    @else
        <p class="lead">Stop the newsletter for <strong>{{ $subscriber->email }}</strong>?</p>
        <form method="POST" action="{{ $action }}">
            @csrf
            <button class="button" type="submit">Yes, unsubscribe me</button>
        </form>
    @endif
@endsection
