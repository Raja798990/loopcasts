@extends('layouts.app')

@section('title', 'Forgot your password?')

@section('content')
<div class="narrow">
    <h1>Forgot your password?</h1>
    <p class="lead">Enter your email and we send you a link to choose a new password.</p>

    @include('auth._messages')

    <form class="admin-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <button class="button block" type="submit">Send reset link</button>
        <p class="meta"><a href="{{ route('login') }}">Back to log in</a></p>
    </form>
</div>
@endsection
