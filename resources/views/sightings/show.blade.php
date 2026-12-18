@extends('layouts.app')

@section('title', 'Sighting of ' . $sighting->missingCase->full_name)

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div class="page-head">
        <span class="eyebrow">Member 2 · F6</span>
        <h1>Sighting of {{ $sighting->missingCase->full_name }}</h1>
        <p class="subtitle">Reported by {{ $sighting->reporter->name }} · {{ $sighting->created_at->diffForHumans() }}</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Where it was seen</h2>
                    <span class="badge">{{ ucfirst($sighting->status) }}</span>
                </div>
                <div id="sightingMap" style="height: 360px; border-radius: 8px; margin-top: 14px;"></div>
            </section>

            <section class="card">
                <h2>What they saw</h2>
                <p class="post-body" style="margin-top: 10px;">{{ $sighting->description }}</p>
                @if ($sighting->photo)
                    <img src="{{ $sighting->photoUrl() }}" alt="Sighting photo"
                         style="max-width: 100%; border-radius: 8px; margin-top: 14px;">
                @endif
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Details</h2>
                <div class="facts">
                    <span><strong>Seen at:</strong> {{ $sighting->sighting_time->format('d M Y, h:i A') }}</span>
                    <span><strong>Area:</strong> {{ $sighting->area->area_name ?? 'Not given' }}</span>
                    <span><strong>Place:</strong> {{ $sighting->location_text ?? 'Pinned on map' }}</span>
                </div>
            </section>

            <section class="card">
                <h2 class="side-title">Missing person</h2>
                <div class="facts">
                    <span><strong>{{ $sighting->missingCase->full_name }}</strong>, {{ $sighting->missingCase->age }}</span>
                    <span>Last seen in {{ $sighting->missingCase->area->area_name ?? 'unknown area' }}</span>
                </div>
                <a href="{{ route('cases.show', $sighting->missingCase) }}" class="btn btn-outline btn-block" style="margin-top: 14px;">View case</a>
                <a href="{{ route('sightings.index', ['case' => $sighting->case_id]) }}" style="display: block; margin-top: 10px;">All sightings for this case</a>
            </section>

            @if ($sighting->canBeEditedBy(auth()->user()))
                <a href="{{ route('sightings.edit', $sighting) }}" class="btn btn-outline btn-block">Edit sighting</a>
            @endif

            @if (auth()->id() === $sighting->reporter_id)
                <form method="POST" action="{{ route('sightings.destroy', $sighting) }}"
                      onsubmit="return confirm('Delete this sighting?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-block">Delete sighting</button>
                </form>
            @endif

            <a href="{{ route('sightings.index') }}">← All sightings</a>
        </aside>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const pin = [{{ $sighting->latitude }}, {{ $sighting->longitude }}];
        const map = L.map('sightingMap').setView(pin, 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        L.marker(pin).addTo(map).bindPopup('Seen here').openPopup();
    });
    </script>
@endsection
