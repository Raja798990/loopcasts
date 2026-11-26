@extends('layouts.app')

@section('title', 'Admin · Subscriptions')

@section('content')
    @include('admin._nav')

    <h1>Subscriptions</h1>
    <p class="lead">Every morning the check sends reminders and lists subscriptions that ended without renewal. Nothing is removed until you decide.</p>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    <h2>Waiting for your decision ({{ $waiting->count() }})</h2>
    @if ($waiting->isEmpty())
        <p class="empty">Nothing to decide.</p>
    @else
        <table class="admin-table">
            <thead><tr><th>Customer</th><th>Product</th><th>Ended on</th><th>Reason</th><th></th></tr></thead>
            <tbody>
                @foreach ($waiting as $subscription)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $subscription->user) }}">{{ $subscription->user->email }}</a></td>
                        <td>{{ $subscription->product->name }}</td>
                        <td>{{ $subscription->ends_on->format('j M Y') }}</td>
                        <td>{{ $subscription->removalReasonLabel() }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.subscriptions.approve', $subscription) }}" style="display:inline">
                                @csrf
                                <button class="button" type="submit">Approve removal</button>
                            </form>
                            <form method="POST" action="{{ route('admin.subscriptions.keep', $subscription) }}" style="display:inline">
                                @csrf
                                <button class="button secondary" type="submit">Keep {{ \App\Support\SubscriptionCheck::EXTRA_DAYS }} days</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Ending in the next {{ \App\Support\SubscriptionCheck::REMINDER_DAYS }} days ({{ $endingSoon->count() }})</h2>
    @if ($endingSoon->isEmpty())
        <p class="empty">None.</p>
    @else
        <table class="admin-table">
            <thead><tr><th>Customer</th><th>Product</th><th>Ends on</th><th>Reminder</th></tr></thead>
            <tbody>
                @foreach ($endingSoon as $subscription)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $subscription->user) }}">{{ $subscription->user->email }}</a></td>
                        <td>{{ $subscription->product->name }}</td>
                        <td>{{ $subscription->ends_on->format('j M Y') }}</td>
                        <td>{{ $subscription->reminder_sent_at ? 'sent '.$subscription->reminder_sent_at->format('j M') : 'not yet' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
