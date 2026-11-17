@extends('layouts.app')

@section('title', 'Search Drives')

@section('content')
    <div class="page-head">
        <div>
            <h1>Search Drives</h1>
            <p class="muted">Organised searches split into zones. Volunteer for one near you.</p>
        </div>
        @auth
            <a href="{{ route('drives.create') }}" class="btn">+ New search drive</a>
        @endauth
    </div>

    <form method="GET" class="filters">
        <select name="area">
            <option value="">All areas</option>
            @foreach ($areas as $area)
                <option value="{{ $area }}" @selected(request('area') === $area)>{{ $area }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">Any status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="btn btn-ghost">Filter</button>
    </form>

    <div class="grid">
        @forelse ($drives as $drive)
            @php $pct = $drive->zones_count ? round($drive->covered_zones_count * 100 / $drive->zones_count) : 0; @endphp
            <a href="{{ route('drives.show', $drive) }}" class="card card-link">
                <span class="badge">{{ $drive->area }}</span>
                <span class="status status-{{ $drive->status }}">{{ ucfirst($drive->status) }}</span>
                <h3>{{ $drive->title }}</h3>
                <p class="meta">{{ $drive->drive_date->format('d M Y') }} · {{ $drive->volunteers_count }} volunteers</p>
                <div class="progress"><span style="width: {{ $pct }}%"></span></div>
                <p class="meta">{{ $drive->covered_zones_count }}/{{ $drive->zones_count }} zones covered</p>
            </a>
        @empty
            <p class="muted">No search drives found.</p>
        @endforelse
    </div>

    {{ $drives->links('pagination::simple-default') }}
@endsection
