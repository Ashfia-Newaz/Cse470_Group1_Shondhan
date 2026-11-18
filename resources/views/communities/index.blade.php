@extends('layouts.app')

@section('title', 'Communities')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F14</span>
        <h1>Communities</h1>
        <p class="subtitle">Join your area group to share updates and plan search drives.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Your communities</h2>
                    <span class="tag">{{ $myCommunities->count() }} joined</span>
                </div>

                @auth
                    @forelse ($myCommunities as $c)
                        <div class="item item-row">
                            <div>
                                <a href="{{ route('communities.show', $c) }}" class="item-title">{{ $c->name }}</a>
                                <div class="muted">{{ $c->area->area_name }} · {{ number_format($c->members_count) }} members</div>
                            </div>
                            <a href="{{ route('communities.show', $c) }}" class="btn btn-outline">Open discussion</a>
                        </div>
                    @empty
                        <p class="empty">You haven't joined a community yet. Pick your area from the list.</p>
                    @endforelse
                @else
                    <p class="empty"><a href="{{ route('login') }}">Log in</a> to see the communities you joined.</p>
                @endauth
            </section>
        </div>

        <aside class="layout-side">
            @include('communities._sidebar')
        </aside>
    </div>
@endsection
