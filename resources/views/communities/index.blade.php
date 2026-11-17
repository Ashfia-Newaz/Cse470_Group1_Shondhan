@extends('layouts.app')

@section('title', 'Communities')

@section('content')
    <div class="page-head">
        <div>
            <h1>Area Communities</h1>
            <p class="muted">Join your area's community to share updates and organise help.</p>
        </div>
        @auth
            <a href="{{ route('communities.create') }}" class="btn">+ New community</a>
        @endauth
    </div>

    <form method="GET" class="filters">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search communities">
        <select name="area">
            <option value="">All areas</option>
            @foreach ($areas as $area)
                <option value="{{ $area }}" @selected(request('area') === $area)>{{ $area }}</option>
            @endforeach
        </select>
        <button class="btn btn-ghost">Filter</button>
    </form>

    <div class="grid">
        @forelse ($communities as $community)
            <a href="{{ route('communities.show', $community) }}" class="card card-link">
                <span class="badge">{{ $community->area }}</span>
                <h3>{{ $community->name }}</h3>
                <p class="muted">{{ \Illuminate\Support\Str::limit($community->description, 90) }}</p>
                <p class="meta">{{ $community->members_count }} members · {{ $community->discussions_count }} discussions</p>
            </a>
        @empty
            <p class="muted">No communities found.</p>
        @endforelse
    </div>

    {{ $communities->links('pagination::simple-default') }}
@endsection
