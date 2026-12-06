@extends('layouts.app')

@section('title', 'Newsletter')

@section('content')
    <h1>LoopCasts weekly</h1>
    <p class="lead">Every Thursday: what is new, one practical tip and the occasional deal. Unsubscribe with one click in every mail.</p>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="errors">
            <strong>Please fix:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form" method="POST" action="{{ route('newsletter.store') }}">
        @csrf

        <label>First name <span class="meta">(optional)</span>
            <input type="text" name="first_name" value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name">
        </label>

        <label>Email
            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required maxlength="255" autocomplete="email">
        </label>

        {{-- Honeypot: hidden for people, filled in by bots. --}}
        <div style="position:absolute; left:-10000px;" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <button class="button" type="submit">Sign up</button>
        <p class="meta">You get a mail to confirm first. We only use your address for this newsletter.</p>
    </form>
@endsection
