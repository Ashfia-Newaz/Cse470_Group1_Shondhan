@extends('layouts.app')

@section('title', 'Search Drives')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F15</span>
        <h1>Search drives</h1>
        <p class="subtitle">Organised searches split into zones. Volunteer for one near you.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Upcoming and active drives</h2>
                    <span class="tag">{{ $drives->total() }} {{ \Illuminate\Support\Str::plural('drive', $drives->total()) }}</span>
                </div>

                @forelse ($drives as $drive)
                    @php $pct = $drive->zones_count ? (int) round($drive->covered_zones_count * 100 / $drive->zones_count) : 0; @endphp
                    <div class="item">
                        <div class="item-row">
                            <div class="stack">
                                <div class="badges">
                                    <span class="badge badge-{{ $drive->status }}">{{ ucfirst($drive->status) }}</span>
                                    <span class="badge">{{ $drive->area->area_name }}</span>
                                </div>
                                <a href="{{ route('drives.show', $drive) }}" class="item-title">{{ $drive->title }}</a>
                                <div class="muted">{{ $drive->drive_date->format('D, d M Y') }} · {{ $drive->volunteers_count }} volunteers · by {{ $drive->organizer->name }}</div>
                            </div>
                            <a href="{{ route('drives.show', $drive) }}" class="btn">View drive</a>
                        </div>
                        <div class="progress"><span style="width: {{ $pct }}%"></span></div>
                        <div class="muted">{{ $drive->covered_zones_count }} of {{ $drive->zones_count }} zones covered</div>
                    </div>
                @empty
                    <p class="empty">No search drives found.</p>
                @endforelse

                {{ $drives->links('pagination::simple-default') }}
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Plan a search</h2>
                <p class="muted" style="margin: 4px 0 14px;">Split an area into zones and assign volunteers.</p>
                @auth
                    <a href="{{ route('drives.create') }}" class="btn btn-block">+ New search drive</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-block">Log in to plan a drive</a>
                @endauth
            </section>

            <section class="card">
                <h2 class="side-title">Filter</h2>
                <form method="GET" class="form">
                    <label>Area / thana
                        <select name="area">
                            <option value="">All areas</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected(request('area') == $area->id)>{{ $area->area_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Status
                        <select name="status">
                            <option value="">All</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">Apply</button>
                </form>
            </section>
        </aside>
    </div>
@endsection
