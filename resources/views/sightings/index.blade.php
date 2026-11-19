@extends('layouts.app')

@section('title', 'Sightings')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F6</span>
        <h1>{{ $case ? 'Sightings of ' . $case->full_name : 'Sightings' }}</h1>
        <p class="subtitle">Reports from people who think they saw a missing person.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Latest sightings</h2>
                    <span class="tag">{{ $sightings->total() }} {{ \Illuminate\Support\Str::plural('sighting', $sightings->total()) }}</span>
                </div>

                @forelse ($sightings as $sighting)
                    <div class="item">
                        <div class="item-row" style="align-items: flex-start; justify-content: flex-start;">
                            @if ($sighting->photo)
                                <img src="{{ $sighting->photoUrl() }}" alt="Sighting photo"
                                     style="width: 90px; height: 90px; object-fit: cover; border-radius: 8px;">
                            @endif
                            <div class="stack">
                                <div class="badges">
                                    <span class="badge">{{ ucfirst($sighting->status) }}</span>
                                    @if ($sighting->area)
                                        <span class="badge">{{ $sighting->area->area_name }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('sightings.show', $sighting) }}" class="item-title">
                                    Sighting of {{ $sighting->missingCase->full_name }}
                                </a>
                                <div class="muted">
                                    Seen {{ $sighting->sighting_time->format('d M Y, h:i A') }}
                                    @if ($sighting->location_text) · {{ \Illuminate\Support\Str::limit($sighting->location_text, 60) }} @endif
                                </div>
                                <p>{{ \Illuminate\Support\Str::limit($sighting->description, 140) }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="empty">No sightings reported yet.</p>
                @endforelse

                {{ $sightings->links('pagination::simple-default') }}
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Seen someone?</h2>
                <p class="muted" style="margin: 4px 0 14px;">Every report helps a family.</p>
                @auth
                    <a href="{{ route('sightings.create', $case ? ['case' => $case->id] : []) }}" class="btn btn-block">+ Report a sighting</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-block">Log in to report a sighting</a>
                @endauth
            </section>

            <section class="card">
                <h2 class="side-title">Filter</h2>
                <form method="GET" class="form">
                    @if ($case)
                        <input type="hidden" name="case" value="{{ $case->id }}">
                    @endif
                    <label>Area / thana
                        <select name="area">
                            <option value="">All areas</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected(request('area') == $area->id)>{{ $area->area_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">Apply</button>
                </form>
                @if ($case)
                    <a href="{{ route('sightings.index') }}" style="display: block; margin-top: 12px;">Show sightings for all cases</a>
                @endif
            </section>
        </aside>
    </div>
@endsection
