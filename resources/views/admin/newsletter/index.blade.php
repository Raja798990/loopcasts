@extends('layouts.app')

@section('title', 'Admin · Newsletter')

@section('content')
    @include('admin._nav')

    <h1>Newsletter</h1>
    <p class="lead">
        {{ number_format($active, 0, ',', '.') }} people receive LoopCasts weekly.
        {{ $newThisMonth }} new through the website this month, {{ $pending }} still have to confirm.
    </p>

    <p><a class="button" href="{{ route('admin.newsletter.export') }}">Download recipients (CSV with unsubscribe links)</a></p>
    <p class="meta">Only confirmed, not unsubscribed addresses. Use the <code>unsubscribe_url</code> column as the link at the bottom of the mail.</p>

    <h2>Unsubscribed ({{ $unsubscribed }})</h2>
    <p>
        @forelse ($byReason as $reason => $total)
            {{ ['link' => 'with the link', 'reply' => 'by replying (sorted by n8n)', 'staff' => 'by staff'][$reason] ?? $reason }}: {{ $total }}@if (! $loop->last) &middot; @endif
        @empty
            Nobody yet.
        @endforelse
    </p>

    @if ($latest->isNotEmpty())
        <table class="admin-table">
            <thead><tr><th>Email</th><th>When</th><th>How</th></tr></thead>
            <tbody>
                @foreach ($latest as $subscriber)
                    <tr>
                        <td>{{ $subscriber->email }}</td>
                        <td>{{ $subscriber->unsubscribed_at->timezone('Europe/Brussels')->format('j M Y H:i') }}</td>
                        <td>{{ $subscriber->unsubscribe_reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
