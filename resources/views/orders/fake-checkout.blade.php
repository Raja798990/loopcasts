@extends('layouts.app')

@section('title', 'Test payment')

@section('content')
<div class="narrow">
    <h1>Test payment</h1>
    <p class="errors">This is a simulated payment page for local testing (PAYMENT_GATEWAY=fake). With a Mollie key the customer sees Mollie's real checkout here.</p>
    <p class="meta">Payment {{ $payment }}</p>

    <div class="fake-actions">
        @foreach (['paid' => 'Paid', 'failed' => 'Failed', 'canceled' => 'Cancel'] as $status => $label)
            <form method="POST" action="{{ route('fake-checkout.update', $payment) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $status }}">
                <button class="button {{ $status === 'paid' ? '' : 'secondary' }}" type="submit">{{ $label }}</button>
            </form>
        @endforeach
    </div>
</div>
@endsection
