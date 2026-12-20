
@extends('layouts.app')

@section('title', $isOwn ? 'My profile' : $profileUser->name)

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F10</span>
        <h1>
            {{ $isOwn ? 'My profile' : $profileUser->name }}
            @include('partials.verified-badge', ['user' => $profileUser])

            @if (!$profileUser->isSafe())
                <span class="badge" style="background-color: #dc3545; color: white;">
                    Not Safe
                </span>
            @endif
        </h1>
        <p class="subtitle">
            {{ $profileUser->helper_points }} helper points
            @if ($rank) · Rank #{{ $rank }} on the <a href="{{ route('leaderboard') }}">leaderboard</a> @endif
        </p>
    </div>

    <div class="layout">
        <div class="layout-main">
            @if ($isOwn)
                <section class="card">
                    <div class="card-head">
                        <h2>Points history</h2>
                        <span class="tag">{{ $profileUser->helper_points }} points</span>
                    </div>

                    @forelse ($history as $entry)
                        <div class="item">
                            <div class="item-row">
                                <div class="stack">
                                    <span class="item-title">{{ $entry->reason }}</span>
                                    <span class="muted">{{ $entry->created_at->format('d M Y') }}</span>
                                </div>
                                <span class="badge badge-completed">+{{ $entry->points }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="empty">No points yet. You earn 10 points when a sighting you reported is confirmed, and 5 when your tip is marked useful.</p>
                    @endforelse
                </section>
            @endif

            <section class="card">
                <h2>Activity</h2>
                <div class="facts" style="margin-top: 10px;">
                    @foreach ($counts as $label => $count)
                        <span><strong>{{ $label }}:</strong> {{ $count }}</span>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="layout-side">
            @if ($isOwn)
                <section class="card">
                    <h2 class="side-title">Edit profile</h2>
                    <form method="POST" action="{{ route('profile.update') }}" class="form">
                        @csrf
                        @method('PATCH')
                        <label>Name
                            <input type="text" name="name" value="{{ old('name', $profileUser->name) }}" minlength="2" maxlength="100" required>
                        </label>
                        <p class="muted">Your email and phone number are never shown to other users.</p>
                        <button class="btn">Save</button>
                    </form>
                </section>
            @endif

            <a href="{{ route('leaderboard') }}">See the leaderboard →</a>
        </aside>
    </div>
@endsection
