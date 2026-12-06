@php($waitingCount = \App\Models\Subscription::where('status', 'pending_removal')->count())
<nav class="filters" aria-label="Admin sections">
    <a href="{{ route('admin.courses.index') }}" class="{{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">Courses</a>
    <a href="{{ route('admin.subscriptions.index') }}" class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">Subscriptions{{ $waitingCount ? " ({$waitingCount} to decide)" : '' }}</a>
    <a href="{{ route('admin.newsletter.index') }}" class="{{ request()->routeIs('admin.newsletter.*') ? 'active' : '' }}">Newsletter</a>
    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Users</a>
</nav>
