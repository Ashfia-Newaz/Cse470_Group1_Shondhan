@extends('layouts.app')

@section('title', 'Map')

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div class="page-head">
        <span class="eyebrow">Member 3 · F11</span>
        <h1>Map</h1>
        <p class="subtitle">Open missing cases and reported sightings around Dhaka.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Cases and sightings</h2>
                    <span class="tag">{{ count($pins) }} {{ \Illuminate\Support\Str::plural('pin', count($pins)) }}</span>
                </div>
                <div id="caseMap" style="height: 520px; border-radius: 8px; border: 1px solid var(--border); margin-top: 14px;"></div>
                <p class="muted" style="margin-top: 10px;">
                    <span style="color: #B4410E;">●</span> Missing case (area centre, approximate)
                    &nbsp;&nbsp;<span style="color: #0F4C81;">●</span> Sighting (exact place)
                </p>
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Filter</h2>
                <form method="GET" action="{{ route('map.index') }}" class="form">
                    <label>Case
                        <select name="case">
                            <option value="">All open cases</option>
                            @foreach ($caseOptions as $option)
                                <option value="{{ $option->id }}" @selected($caseId == $option->id)>{{ $option->full_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="check"><input type="checkbox" name="recent" value="1" @checked($lastWeek)> Only the last 7 days</label>
                    <button class="btn">Apply</button>
                </form>
            </section>

            @if (count($pins) === 0)
                <section class="card">
                    <p class="muted">Nothing to show for this filter.</p>
                </section>
            @endif
        </aside>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const pins = @json($pins);
        const map = L.map('caseMap').setView([23.8103, 90.4125], 12); // Dhaka
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const colours = { case: '#B4410E', sighting: '#0F4C81' };
        const markers = [];

        pins.forEach(function (pin) {
            const marker = L.circleMarker([pin.lat, pin.lng], {
                radius: pin.type === 'case' ? 10 : 8,
                color: colours[pin.type],
                fillColor: colours[pin.type],
                fillOpacity: 0.6,
                weight: 2
            }).addTo(map);

            // Build the popup with text nodes so user text is never read as HTML
            const box = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = pin.title;
            const text = document.createElement('div');
            text.textContent = pin.text;
            const link = document.createElement('a');
            link.href = pin.url;
            link.textContent = pin.type === 'case' ? 'View case' : 'View sighting';
            box.append(title, text, link);
            marker.bindPopup(box);
            markers.push(marker);
        });

        // Zoom to fit all pins
        if (markers.length) {
            map.fitBounds(L.featureGroup(markers).getBounds().pad(0.2), { maxZoom: 15 });
        }
    });
    </script>
@endsection
