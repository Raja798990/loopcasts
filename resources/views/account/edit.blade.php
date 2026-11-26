@extends('layouts.app')

@section('title', 'My account')

@section('content')
    <h1>My account</h1>
    <p class="lead">Your details, your password and your invoices.</p>

    @if (session('status') === 'password-updated')
        <p class="notice">Your password is changed.</p>
    @elseif (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    <h2>Subscription</h2>
    @if ($subscription && $subscription->status === 'pending_removal')
        <p>{{ $subscription->product->name }}: ended on {{ $subscription->ends_on->format('j F Y') }}. You keep access for a short while. <a href="{{ route('orders.create', $subscription->product) }}">Renew now</a></p>
    @elseif ($subscription)
        <p>{{ $subscription->product->name }}, {{ $subscription->ends_on ? 'until '.$subscription->ends_on->format('j F Y') : 'runs until you cancel' }}.</p>
    @else
        <p>No running subscription. <a href="{{ route('pricing') }}">See the prices</a></p>
    @endif

    <h2>Your details</h2>
    @if ($errors->any())
        <div class="errors">
            <strong>Please fix:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form" method="POST" action="{{ route('account.update') }}">
        @csrf
        @method('PUT')

        <label>Name
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
        </label>

        <label>Email (you log in with this)
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
        </label>

        <label>Company <span class="meta">(optional)</span>
            <input type="text" name="company" value="{{ old('company', $user->company) }}" maxlength="255" autocomplete="organization">
        </label>

        <label>Country
            <select name="country">
                <option value="">— choose —</option>
                @foreach ($countries as $code => $name)
                    <option value="{{ $code }}" @selected(old('country', $user->country) === $code)>{{ $name }}</option>
                @endforeach
            </select>
        </label>

        <label>VAT number <span class="meta">(companies only)</span>
            <input type="text" name="vat_number" value="{{ old('vat_number', $user->vat_number) }}" maxlength="20" placeholder="BE0123456789">
        </label>

        <button class="button" type="submit">Save my details</button>
    </form>

    <h2>Change password</h2>
    @if ($errors->updatePassword->any())
        <div class="errors">
            <strong>Please fix:</strong>
            <ul>@foreach ($errors->updatePassword->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form" method="POST" action="{{ route('user-password.update') }}">
        @csrf
        @method('PUT')

        <label>Current password
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>

        <label>New password <span class="meta">(at least 8 characters)</span>
            <input type="password" name="password" required autocomplete="new-password">
        </label>

        <label>New password again
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>

        <button class="button" type="submit">Change password</button>
    </form>

    <h2>Invoices</h2>
    @if ($orders->isEmpty())
        <p class="empty">No orders yet.</p>
    @else
        <table class="admin-table">
            <thead>
                <tr><th>Invoice</th><th>Date</th><th>Product</th><th>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->invoice_nr ?? '—' }}</td>
                        <td>{{ $order->ordered_on?->format('j M Y') }}</td>
                        <td>{{ $order->product->name }}{{ $order->course ? ': '.$order->course->title : '' }}</td>
                        <td>{{ \App\Support\Money::euro($order->total_cents) ?? '—' }}</td>
                        <td>{{ $order->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
