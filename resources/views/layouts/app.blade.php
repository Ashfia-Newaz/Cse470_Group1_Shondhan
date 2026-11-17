<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Shondhan')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/shondhan.css') }}">
</head>
<body>
<<<<<<< HEAD
    <nav>
        <a href="/">Home</a>
        <a href="{{ route('cases.index') }}">Cases</a>
        <a href="{{ route('cases.create') }}">Report Missing</a>
        <a href="#">Communities</a>
        <a href="#">Messages</a>
        <a href="{{ route('verify.index') }}">Verify Cases</a>
    </nav>
=======
    <header class="site-header">
        <div class="header-inner">
            <a href="/" class="brand">Shondhan</a>
            <nav class="main-nav" aria-label="Main">
                <a href="/" class="{{ request()->is('/') ? 'active' : '' }}">Home</a>
                <a href="#">Report Missing</a>
                <a href="#">Case</a>
                <a href="{{ route('communities.index') }}" class="{{ request()->is('communities*', 'discussions*') ? 'active' : '' }}">Communities</a>
                <a href="{{ route('drives.index') }}" class="{{ request()->is('drives*') ? 'active' : '' }}">Search Drives</a>
                <a href="#">Messages</a>
                <a href="#">Admin</a>
            </nav>
            <div class="profile">
                @auth
                    <span class="avatar" aria-hidden="true">{{ strtoupper(collect(explode(' ', auth()->user()->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('')) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button class="link-button">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-small">Sign up</a>
                @endauth
            </div>
        </div>
    </header>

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
>>>>>>> 24a3b78425bbebf38148a368b423118038cde24b

        @yield('content')
    </main>

    <footer class="site-footer">Shondhan © 2026</footer>
</body>
</html>
