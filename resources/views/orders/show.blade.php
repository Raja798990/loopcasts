@extends('layouts.app')

@section('title', 'Order '.$order->id)

@section('content')
<div class="narrow">
    @php
        $euro = fn (?int $cents) => '€ '.number_format(($cents ?? 0) / 100, 2, ',', '.');
        $what = $order->product->name.($order->course ? ' – '.$order->course->title : '');
    @endphp

    @include('orders._steps', ['step' => $order->status === 'paid' ? 3 : 2])

    @if ($order->status === 'paid')
        <h1>Payment received – your access is ready</h1>
        <p class="notice">Invoice {{ $order->invoice_nr }}. We also sent you an email.</p>
    @elseif ($order->status === 'failed')
        <h1>The payment did not go through</h1>
        <p class="errors">Nothing was charged. You can try again.</p>
    @elseif ($order->status === 'cancelled')
        <h1>Payment cancelled</h1>
        <p class="lead">Nothing was charged. You can try again whenever you like.</p>
    @elseif ($order->payment_id)
        <h1>Waiting for the payment confirmation</h1>
        <p class="lead">This usually takes a few seconds. Refresh this page, or pay again if you closed the payment page.</p>
    @else
        <h1>Check your order</h1>
    @endif

    <table class="admin-table order-summary">
        <tr><th>Product</th><td>{{ $what }}</td></tr>
        <tr><th>Price excl. VAT</th><td>{{ $euro($order->price_excl_cents) }}</td></tr>
        <tr><th>VAT {{ $order->vat_rate }}%</th><td>{{ $euro($order->vat_cents) }}</td></tr>
        <tr class="total"><th>Total</th><td><strong>{{ $euro($order->total_cents) }}</strong></td></tr>
        @if ($order->vat_rule === 'reverse_charge')
            <tr><th>Note</th><td>VAT reverse charged ({{ $order->vat_number }})</td></tr>
        @endif
    </table>

    @if ($order->status === 'paid')
        <p><a class="button block" href="{{ $order->course ? route('courses.show', $order->course) : route('members.index') }}">Start watching</a></p>
    @else
        <form method="POST" action="{{ route('orders.pay', $order) }}">
            @csrf
            <button class="button block" type="submit">{{ $order->payment_id ? 'Pay again' : 'Pay '.$euro($order->total_cents) }}</button>
        </form>
        <p class="meta">You pay on the secure page of our payment provider (Bancontact, credit card, iDEAL…).</p>
    @endif
</div>
@endsection
