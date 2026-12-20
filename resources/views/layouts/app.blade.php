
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

                    {{-- Notification Bell --}}
                    <div class="notification-wrapper">
                        <button type="button" id="notificationBell" class="notification-bell" aria-label="Notifications">
                            🔔
                            <span id="notificationCount" class="notification-count" style="display: none;">0</span>
                        </button>

                        <div id="notificationDropdown" class="notification-dropdown" style="display: none;">
                            <div class="notification-header">
                                <strong>Notifications</strong>
                            </div>

                            <div id="notificationList">
                                <p>Loading notifications...</p>
                            </div>
                        </div>
                    </div>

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

    {{-- Notification JavaScript --}}
    @auth
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const bell = document.getElementById('notificationBell');
        const dropdown = document.getElementById('notificationDropdown');
        const list = document.getElementById('notificationList');
        const count = document.getElementById('notificationCount');

        if (!bell || !dropdown || !list || !count) return;

        const notificationsUrl = @json(route('notifications.index'));
        const readUrl = @json(url('/notifications'));
        const csrfToken = @json(csrf_token());

        let latestTimestamp = null;
        let notificationsLoaded = false;

        function updateCount(number) {
            count.textContent = number;
            count.style.display = number > 0 ? 'flex' : 'none';
        }

        function renderNotifications(items) {
            if (!items.length && !list.children.length) {
                list.innerHTML =
                    '<p class="notification-empty">No notifications yet.</p>';
                return;
            }

            // Show the newest notification first.
            [...items].reverse().forEach(notification => {

                // Prevent duplicate notifications during polling.
                if (document.getElementById('notification-' + notification.id)) {
                    return;
                }

                const item = document.createElement('div');
                item.id = 'notification-' + notification.id;
                item.className = 'notification-item' +
                    (notification.is_read ? '' : ' unread');

                const message = document.createElement('div');
                message.textContent = notification.message;

                const time = document.createElement('span');
                time.className = 'notification-time';
                time.textContent = new Date(
                    notification.created_at
                ).toLocaleString();

                item.appendChild(message);
                item.appendChild(time);

                item.addEventListener('click', async function () {
                    try {
                        const response = await fetch(
                            `${readUrl}/${notification.id}/read`,
                            {
                                method: 'PATCH',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json'
                                }
                            }
                        );

                        if (!response.ok) {
                            throw new Error('Could not mark notification as read.');
                        }

                        notification.is_read = true;
                        item.classList.remove('unread');

                        const refreshResponse = await fetch(notificationsUrl, {
                            headers: { 'Accept': 'application/json' }
                        });

                        if (refreshResponse.ok) {
                            const data = await refreshResponse.json();
                            updateCount(data.unread_count);
                        }

                        if (notification.link) {
                            window.location.href = notification.link;
                        }

                    } catch (error) {
                        console.error('Notification error:', error);
                    }
                });

                list.prepend(item);
            });

            const emptyMessage = list.querySelector('.notification-empty');

            if (emptyMessage && list.querySelector('.notification-item')) {
                emptyMessage.remove();
            }
        }

        async function loadNotifications(initial = false) {
            try {
                let url = notificationsUrl;

                if (!initial && latestTimestamp) {
                    url += '?since=' + encodeURIComponent(latestTimestamp);
                }

                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) return;

                const data = await response.json();

                if (initial) {
                    list.innerHTML = '';
                    renderNotifications(data.notifications);
                    notificationsLoaded = true;
                } else {
                    renderNotifications(data.notifications);
                }

                // Always use the server timestamp for polling.
                latestTimestamp = data.server_time || latestTimestamp;

                updateCount(data.unread_count);

            } catch (error) {
                console.error('Notification loading failed:', error);
            }
        }

        // Open and close the notification dropdown.
        bell.addEventListener('click', function () {
            dropdown.style.display =
                dropdown.style.display === 'none' ? 'block' : 'none';
        });

        // Close dropdown when clicking outside.
        document.addEventListener('click', function (event) {
            if (!bell.contains(event.target) &&
                !dropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        // Load notifications when the page opens.
        loadNotifications(true);

        // Check for new notifications every 20 seconds.
        setInterval(function () {
            if (document.visibilityState === 'visible' && notificationsLoaded) {
                loadNotifications(false);
            }
        }, 20000);
    });
    </script>
    @endauth

</body>
</html>

