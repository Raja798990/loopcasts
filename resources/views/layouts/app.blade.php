<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LoopCasts') | LoopCasts</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <div id="menu">
        <div class="wrap">
            <a class="brand" href="{{ route('home') }}">Loop<span>Casts</span></a>
            <a class="link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
            <a class="link {{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}">Courses</a>
            @if (auth()->user()?->is_admin)
                <a class="link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}">Admin</a>
            @endif
        </div>
    </div>

    <main class="wrap">
        @yield('content')
    </main>

    <div id="footer">
        <div class="wrap">&copy; {{ date('Y') }} LoopCasts BV</div>
    </div>
</body>
</html>
