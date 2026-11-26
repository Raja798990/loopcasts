@extends('layouts.app')

@section('title', 'Support')

@section('content')
    <h1>Ask a question</h1>
    <p class="lead">We answer within one working day. Forgot your password? <a href="{{ route('password.request') }}">Reset it yourself</a>, that is quicker.</p>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="errors">
            <strong>Please fix:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form" method="POST" action="{{ route('support.store') }}">
        @csrf

        <label>Your name <span class="meta">(optional)</span>
            <input type="text" name="name" value="{{ old('name', $user?->name) }}" maxlength="100" autocomplete="name">
        </label>

        <label>Email <span class="meta">(the one you ordered with, if you have an account)</span>
            <input type="email" name="email" value="{{ old('email', $user?->email) }}" required maxlength="255" autocomplete="email">
        </label>

        <label>Subject
            <input type="text" name="subject" value="{{ old('subject') }}" required maxlength="150">
        </label>

        <label>Your question
            <textarea name="message" rows="7" required minlength="10" maxlength="5000">{{ old('message') }}</textarea>
        </label>

        <button class="button" type="submit">Send</button>
    </form>
@endsection
