<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Shondhan')</title>
</head>
<body>
    <nav>
        <a href="/">Home</a>
        <a href="{{ route('cases.create') }}">Report Missing</a>
        <a href="#">Communities</a>
        <a href="#">Messages</a>
        <a href="#">Admin</a>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer>Shondhan © 2026</footer>
</body>
</html>