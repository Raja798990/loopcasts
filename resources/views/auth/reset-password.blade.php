@extends('layouts.app')

@section('title', 'Choose a new password')

@section('content')
<div class="narrow">
    <h1>Choose a new password</h1>

    @include('auth._messages')

    <form class="admin-form" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label>Email
            <input type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
        </label>
        <label>New password
            <input type="password" name="password" required autofocus autocomplete="new-password">
        </label>
        <label>Repeat new password
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button class="button block" type="submit">Save new password</button>
    </form>
</div>
@endsection
