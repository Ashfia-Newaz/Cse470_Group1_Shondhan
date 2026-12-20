@extends('layouts.app')

@section('title', 'Home')

{{-- F5: Front Page --}}
@section('content')
    <style>
        .home-hero { padding: 20px 0 32px; max-width: 720px; }
        .home-hero .subtitle { margin: 10px 0 20px; font-size: 17px; }
        .home-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .home-section { margin-bottom: 36px; }
        .home-section .card-head { margin-bottom: 14px; }
        .home-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 18px; }
        .case-card { padding: 0; overflow: hidden; display: flex; flex-direction: column; text-decoration: none; color: var(--text); }
        .case-card:hover { border-color: var(--primary); color: var(--text); }
        .case-photo { width: 100%; height: 210px; object-fit: cover; object-position: center 25%; display: block; background: var(--primary-soft); }
        .case-initial { display: flex; align-items: center; justify-content: center; font-size: 56px; font-weight: 700; color: var(--primary); }
        .case-info { padding: 16px; display: flex; flex-direction: column; gap: 8px; }
    </style>

    @if ($pendingStories > 0)
        <div class="alert alert-success">
            {{ $pendingStories }} {{ $pendingStories === 1 ? 'story is' : 'stories are' }} waiting for approval.
            <a href="{{ route('stories.admin') }}">Review now</a>
        </div>
    @endif

    <section class="home-hero">
        <h1>Help bring missing people home</h1>
        <p class="subtitle">Report a missing person, share what you have seen and help families in your area.</p>
        <div class="home-actions">
            <a href="{{ route('cases.create') }}" class="btn">Report a missing person</a>
            <a href="{{ route('sightings.create') }}" class="btn btn-outline">Report a sighting</a>
        </div>
    </section>

    <section class="home-section">
        <div class="card-head">
            <h2>Urgent cases</h2>
            <a href="{{ route('cases.index') }}" class="strong-link">See all cases</a>
        </div>
        @if ($urgentCases->isEmpty())
            <div class="card muted">No urgent cases right now.</div>
        @else
            <div class="home-grid">
                @foreach ($urgentCases as $case)
                    <a href="{{ route('cases.show', $case) }}" class="card case-card">
                        @if ($case->photoUrl())
                            <img class="case-photo" src="{{ $case->photoUrl() }}" alt="Photo of {{ $case->full_name }}">
                        @else
                            <div class="case-photo case-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($case->full_name, 0, 1)) }}</div>
                        @endif
                        <div class="case-info">
                            <div class="badges">
                                @foreach ($case->urgentReasons() as $reason)
                                    <span class="badge badge-urgent">{{ $reason }}</span>
                                @endforeach
                            </div>
                            <span class="item-title">{{ $case->full_name }}, {{ $case->age }}</span>
                            <span class="muted">Last seen in {{ $case->area->area_name ?? 'unknown area' }} on {{ $case->last_seen_at->format('d M Y') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="home-section">
        <div class="card-head">
            <h2>Reunion stories</h2>
            <a href="{{ route('stories.index') }}" class="strong-link">Read all stories</a>
        </div>
        @if ($stories->isEmpty())
            <div class="card muted">No stories yet. Families can share one after their loved one is found.</div>
        @else
            <div class="home-grid">
                @foreach ($stories as $story)
                    @include('stories._card', ['story' => $story])
                @endforeach
            </div>
        @endif
    </section>
@endsection
