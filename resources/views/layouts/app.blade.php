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
            @auth
                <a class="link {{ request()->routeIs('members.*') ? 'active' : '' }}" href="{{ route('members.index') }}">My courses</a>
                @if (auth()->user()->is_admin)
                    <a class="link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}">Admin</a>
                @endif
                <form class="menu-logout" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            @else
                <a class="link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Log in</a>
            @endauth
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
