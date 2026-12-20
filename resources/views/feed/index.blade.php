@extends('layouts.app')

@section('title', 'Area Feed')

@php
    $badge = ['active' => 'badge-urgent', 'sighting' => 'badge-ongoing', 'found' => 'badge-completed', 'closed' => 'badge-planned'];
    $statusNames = ['open' => 'Still missing', 'active' => 'Active', 'sighting' => 'Sighting reported', 'found' => 'Found', 'closed' => 'Closed', 'all' => 'All'];
    $areaName = $areaId ? optional($areas->firstWhere('id', $areaId))->area_name : null;
@endphp

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F12</span>
        <h1>Area Feed</h1>
        <p class="subtitle">Missing cases near you, newest first.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>{{ $areaName ? 'Cases in '.$areaName : 'Cases in all areas' }}
                        @if ($areaId) @include('partials.follow-button', ['type' => 'area', 'id' => $areaId]) @endif
                    </h2>
                    <span class="tag">{{ $cases->total() }} {{ \Illuminate\Support\Str::plural('case', $cases->total()) }}</span>
                </div>

                @forelse ($cases as $case)
                    <div class="item item-row">
                        <div class="item-row" style="justify-content: flex-start;">
                            @if ($case->photoUrl())
                                <img src="{{ $case->photoUrl() }}" alt="Photo of {{ $case->full_name }}" style="width: 64px; height: 64px; object-fit: cover; border-radius: 8px;">
                            @endif
                            <div class="stack">
                                <div class="badges">
                                    <span class="badge {{ $badge[$case->status] ?? '' }}">{{ ucfirst($case->status) }}</span>
                                    <span class="badge">{{ $case->area->area_name ?? 'Unknown area' }}</span>
                                </div>
                                <a href="{{ route('cases.show', $case) }}" class="item-title">{{ $case->full_name }}</a>
                                <div class="muted">{{ $case->age }} years · {{ ucfirst($case->gender) }} · last seen {{ $case->last_seen_at->format('d M Y') }}</div>
                            </div>
                        </div>
                        <div class="actions">
                            @include('partials.follow-button', ['type' => 'case', 'id' => $case->id])
                            <a href="{{ route('cases.show', $case) }}" class="btn btn-outline btn-small">View case</a>
                        </div>
                    </div>
                @empty
                    <p class="empty">No cases match these filters.</p>
                @endforelse

                {{ $cases->links('pagination::simple-default') }}
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Search and filter</h2>
                <form method="GET" action="{{ route('feed.index') }}" class="form">
                    <label>Name
                        <input type="search" name="q" value="{{ $search }}" placeholder="Search by name">
                    </label>
                    <label>Area / thana
                        <select name="area">
                            <option value="">All areas</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected($areaId == $area->id)>{{ $area->area_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="item-row" style="gap: 10px; flex-wrap: nowrap;">
                        <label style="flex: 1;">Min age
                            <input type="number" name="min_age" min="0" max="120" value="{{ $minAge }}">
                        </label>
                        <label style="flex: 1;">Max age
                            <input type="number" name="max_age" min="0" max="120" value="{{ $maxAge }}">
                        </label>
                    </div>
                    <label>Status
                        <select name="status">
                            @foreach ($statusNames as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">Apply</button>
                    <a href="{{ route('feed.index', ['area' => '']) }}" class="muted">Clear filters</a>
                </form>
            </section>
        </aside>
    </div>
@endsection
