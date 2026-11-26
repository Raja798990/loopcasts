@extends('layouts.app')

@section('title', 'Admin · '.$user->email)

@section('content')
    @include('admin._nav')

    <p class="meta"><a href="{{ route('admin.users.index') }}">&larr; Back to users</a></p>
    <h1>{{ $user->name ?? $user->email }}</h1>
    <p class="lead">
        {{ $user->email }}
        @if ($user->company) &middot; {{ $user->company }} @endif
        @if ($user->country) &middot; {{ $user->country }} @endif
        @if ($user->vat_number) &middot; {{ $user->vat_number }} @endif
        @if ($user->is_admin) &middot; <span class="badge">staff</span> @endif
    </p>
    <p class="meta">
        Account since {{ $user->created_at?->format('j F Y') ?? 'import' }}.
        {{ $user->legacy_md5 ? 'Has not logged in on the new site yet (old password still waiting to be upgraded).' : '' }}
    </p>

    <h2>Access today</h2>
    @if ($current)
        <p>{{ $current->product->name }}, {{ $current->ends_on ? 'until '.$current->ends_on->format('j F Y') : 'runs until cancelled' }} ({{ $current->status }}).</p>
    @else
        <p>No running subscription.</p>
    @endif

    <h2>Subscriptions</h2>
    @if ($subscriptions->isEmpty())
        <p class="empty">None.</p>
    @else
        <table class="admin-table">
            <thead><tr><th>Product</th><th>From</th><th>Until</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->product->name }}</td>
                        <td>{{ $subscription->starts_on->format('j M Y') }}</td>
                        <td>{{ $subscription->ends_on?->format('j M Y') ?? '—' }}</td>
                        <td>{{ $subscription->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Orders</h2>
    @if ($orders->isEmpty())
        <p class="empty">None.</p>
    @else
        <table class="admin-table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Product</th><th>VAT</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="{{ $order->invoice_nr ? '' : 'missing' }}">{{ $order->invoice_nr ?? 'none' }}</td>
                        <td>{{ $order->ordered_on?->format('j M Y') }}</td>
                        <td>{{ $order->product->name }}{{ $order->course ? ': '.$order->course->title : '' }}</td>
                        <td>{{ $order->vat_rate !== null ? $order->vat_rate.'%' : '—' }}</td>
                        <td>{{ \App\Support\Money::euro($order->total_cents) ?? '—' }}</td>
                        <td>{{ $order->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
