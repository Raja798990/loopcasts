@extends('layouts.app')

@section('title', 'Create an account')

@section('content')
<div class="narrow">
    <h1>Create an account</h1>
    <p class="lead">Already bought something on the old site? Then you already have an account: <a href="{{ route('login') }}">log in</a> instead.</p>

    @include('auth._messages')

    <form class="admin-form" method="POST" action="{{ route('register') }}">
        @csrf
        <label>Name
            <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="255">
        </label>
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        <label>Repeat password
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button class="button block" type="submit">Create account</button>
    </form>
</div>
@endsection
