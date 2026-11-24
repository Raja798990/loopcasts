@extends('layouts.app')

@section('title', 'Pricing')
@section('description', 'LoopCasts subscriptions: monthly, yearly or a team licence.')

@section('content')
    <h1>Pricing</h1>
    <p class="lead">All courses with one subscription, or buy a single course from its page. Prices excl. VAT.</p>

    <div class="grid">
        @foreach ($products as $product)
            <div class="card">
                <h2>{{ $product->name }}</h2>
                <p class="price-big">€ {{ number_format($product->price_cents / 100, 0, ',', '.') }}</p>
                <p class="meta">
                    @switch($product->code)
                        @case('monthly') per month, access to every course @break
                        @case('yearly') per year, access to every course — most popular @break
                        @case('team') per year, for a team (5 seats) @break
                    @endswitch
                </p>
                <a class="button" href="{{ route('orders.create', $product) }}">Order</a>
            </div>
        @endforeach
    </div>
@endsection
