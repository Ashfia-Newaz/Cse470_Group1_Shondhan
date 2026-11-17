<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Shondhan')</title>
    <link rel="stylesheet" href="{{ asset('css/shondhan.css') }}">
</head>
<body>
    <nav class="navbar">
        <a href="/" class="brand">Shondhan</a>
        <div class="nav-links">
            <a href="/">Home</a>
            <a href="#">Report Missing</a>
            <a href="{{ route('communities.index') }}">Communities</a>
            <a href="{{ route('drives.index') }}">Search Drives</a>
            <a href="#">Messages</a>
            <a href="#">Admin</a>
        </div>
        <div class="nav-auth">
            @auth
                <span class="muted">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button class="btn btn-small btn-ghost">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-small">Sign up</a>
            @endauth
        </div>
    </nav>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">Shondhan © 2026</footer>
</body>
</html>
