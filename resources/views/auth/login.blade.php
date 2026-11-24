@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="narrow">
    <h1>Log in</h1>
    <p class="lead">Customers of the old site can use their old password: it is upgraded automatically.</p>

    @include('auth._messages')

    <form class="admin-form" method="POST" action="{{ route('login') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <label class="inline"><input type="checkbox" name="remember"> Keep me logged in</label>
        <button class="button block" type="submit">Log in</button>
        <p class="meta">
            <a href="{{ route('password.request') }}">Forgot your password?</a> &middot;
            <a href="{{ route('register') }}">Create an account</a>
        </p>
    </form>
</div>
@endsection
