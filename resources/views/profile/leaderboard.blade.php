@extends('layouts.app')

@section('title', 'Leaderboard')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F10</span>
        <h1>Top helpers</h1>
        <p class="subtitle">People whose sightings and tips helped families the most.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Leaderboard</h2>
                    <span class="tag">Top {{ $leaders->count() }}</span>
                </div>

                @forelse ($leaders as $i => $leader)
                    <div class="item">
                        <div class="item-row">
                            <div class="stack">
                                <a href="{{ route('profile.show', $leader) }}" class="item-title">
                                    #{{ $i + 1 }} {{ $leader->name }}
                                </a>
                            </div>
                            <span class="badge">{{ $leader->helper_points }} points</span>
                        </div>
                    </div>
                @empty
                    <p class="empty">No helper points yet.</p>
                @endforelse
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">How to earn points</h2>
                <div class="facts">
                    <span><strong>+{{ $sighting }}</strong> when a sighting you reported is confirmed</span>
                    <span><strong>+{{ $tip }}</strong> when a tip you sent is marked useful</span>
                </div>
            </section>
            @auth
                <a href="{{ route('profile.mine') }}">My profile →</a>
            @endauth
        </aside>
    </div>
@endsection
