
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
    <header class="site-header">
        <div class="header-inner">
            <a href="/" class="brand">Shondhan</a>
                <nav class="main-nav" aria-label="Main">
                <a href="/" class="{{ request()->is('/') ? 'active' : '' }}">Home</a>
                <a href="{{ route('cases.create') }}" class="{{ request()->is('cases/create') ? 'active' : '' }}">Report Missing</a>
                <a href="{{ route('cases.index') }}" class="{{ request()->is('cases') || request()->is('cases/*') && !request()->is('cases/create') ? 'active' : '' }}">Cases</a>
                <a href="{{ route('feed.index') }}" class="{{ request()->is('feed') ? 'active' : '' }}">Area Feed</a>
                <a href="{{ route('map.index') }}" class="{{ request()->is('map') ? 'active' : '' }}">Map</a>
                <a href="{{ route('communities.index') }}" class="{{ request()->is('communities*', 'discussions*') ? 'active' : '' }}">Communities</a>
                <a href="{{ route('drives.index') }}" class="{{ request()->is('drives*') ? 'active' : '' }}">Search Drives</a>
                <a href="{{ route('sightings.index') }}" class="{{ request()->is('sightings*') ? 'active' : '' }}">Sightings</a>
                <a href="{{ route('found-persons.index') }}" class="{{ request()->is('found-persons*') ? 'active' : '' }}">Found Persons</a>
                <a href="{{ route('leaderboard') }}" class="{{ request()->is('leaderboard*') ? 'active' : '' }}">Leaderboard</a>

                @auth
                    <a href="{{ route('matches.index') }}" class="{{ request()->is('matches*') ? 'active' : '' }}">Matches</a>
                    <a href="{{ route('profile.mine') }}" class="{{ request()->is('profile*') ? 'active' : '' }}">My profile</a>

                    @if (auth()->user()->role !== 'admin')
                        <a href="{{ route('reports.index') }}" class="{{ request()->is('reports*') ? 'active' : '' }}">Report / Block</a>
                    @endif
                @endauth

                <a href="{{ url('/messages') }}">Messages</a>

                @if (auth()->check() && in_array(auth()->user()->role, ['official', 'admin']))
                    <a href="{{ route('verify.index') }}" class="{{ request()->is('verify*') ? 'active' : '' }}">Verify Cases</a>
                @endif

                <a href="{{ route('verification.create') }}" class="{{ request()->is('verification') ? 'active' : '' }}">Become Official</a>

                @if (auth()->check() && auth()->user()->role === 'admin')
                    <a href="{{ route('verification.admin') }}" class="{{ request()->is('admin/verifications*') ? 'active' : '' }}">Verification Requests</a>

                    <a href="{{ route('admin.reports.index') }}" class="{{ request()->is('admin/reports*') ? 'active' : '' }}">User Reports</a>
                @endif

            </nav>
            <div class="profile">
                @auth
                    <span class="avatar" aria-hidden="true">{{ strtoupper(collect(explode(' ', auth()->user()->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('')) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                    <a href="{{ route('follows.index') }}" class="{{ request()->is('following') ? 'active' : '' }}">Following</a>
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

        @yield('content')
    
    </main>

    <footer class="site-footer">Shondhan © 2026</footer>
</body>
</html>
