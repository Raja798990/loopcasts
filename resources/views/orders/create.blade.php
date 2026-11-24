@extends('layouts.app')

@section('title', 'Order')

@section('content')
<div class="narrow">
    @include('orders._steps', ['step' => 1])
    <h1>Order: {{ $product->name }}{{ $course ? ' – '.$course->title : '' }}</h1>
    <p class="lead">€ {{ number_format($priceCents / 100, 2, ',', '.') }} excl. VAT. On the next step you see the VAT and the total before you pay.</p>

    @include('auth._messages')

    <form class="admin-form" method="POST" action="{{ route('orders.store', $product) }}">
        @csrf
        @if ($course)
            <input type="hidden" name="course" value="{{ $course->slug }}">
        @endif

        <label>Name
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
        </label>

        <label>Company <span class="meta">(optional)</span>
            <input type="text" name="company" value="{{ old('company', $user->company) }}" maxlength="255" autocomplete="organization">
        </label>

        <label>Country
            <select name="country" required>
                <option value="">— choose —</option>
                @foreach ($countries as $code => $name)
                    <option value="{{ $code }}" @selected(old('country', $user->country) === $code)>{{ $name }}</option>
                @endforeach
            </select>
        </label>

        <label>VAT number <span class="meta">(companies only, e.g. BE0123456789)</span>
            <input type="text" name="vat_number" value="{{ old('vat_number', $user->vat_number) }}" maxlength="20" placeholder="BE0123456789">
        </label>

        <p class="meta">
            Belgium: 21% VAT. Other EU countries: 21%, or 0% (VAT reverse charged) for a company with a VAT number.
            Outside the EU: no VAT.
        </p>

        <button class="button block" type="submit">Next: check the amounts</button>
    </form>
</div>
@endsection
