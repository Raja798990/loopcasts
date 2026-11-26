@extends('layouts.app')

@section('title', 'Admin · Users')

@section('content')
    @include('admin._nav')

    <h1>Users</h1>
    <p class="lead">{{ number_format($total, 0, ',', '.') }} accounts. Search by email, name or company.</p>

    <form class="admin-form" method="GET" action="{{ route('admin.users.index') }}">
        <label>Search
            <input type="search" name="q" value="{{ $search }}" placeholder="name@company.be">
        </label>
        <button class="button" type="submit">Search</button>
    </form>

    @if ($users->isEmpty())
        <p class="empty">No users found.</p>
    @else
        <table class="admin-table">
            <thead>
                <tr><th>Email</th><th>Name</th><th>Company</th><th>Country</th><th>Orders</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->email }}@if ($user->is_admin) <span class="badge">staff</span>@endif</td>
                        <td class="{{ $user->name ? '' : 'missing' }}">{{ $user->name ?? 'missing' }}</td>
                        <td>{{ $user->company }}</td>
                        <td>{{ $user->country }}</td>
                        <td>{{ $user->orders_count }}</td>
                        <td><a href="{{ route('admin.users.show', $user) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="pager">
            @if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">&larr; Previous</a>@endif
            <span class="meta">Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
            @if ($users->nextPageUrl())<a class="next" href="{{ $users->nextPageUrl() }}">Next &rarr;</a>@endif
        </p>
    @endif
@endsection
