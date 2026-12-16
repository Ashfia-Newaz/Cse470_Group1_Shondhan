@extends('layouts.app')

@section('title', 'Matches for '.$case->full_name)

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F8</span>
        <h1>Matches for {{ $case->full_name }}</h1>
        <p class="subtitle">
            {{ ucfirst($case->gender) }}, age {{ $case->age }}, last seen in {{ $case->area->area_name ?? 'unknown area' }}
            on {{ $case->last_seen_at->format('d M Y') }}
        </p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Suggested matches</h2>
                    <span class="tag">{{ $matches->count() }} {{ \Illuminate\Support\Str::plural('match', $matches->count()) }}</span>
                </div>

                @forelse ($matches as $match)
                    @include('matches._card', ['match' => $match])
                @empty
                    <p class="empty">No matches yet. New found-person posts and sightings are checked automatically.</p>
                @endforelse
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">The case</h2>
                <div class="facts">
                    <span><strong>Status:</strong> {{ ucfirst($case->status) }}</span>
                    <span><strong>Marks:</strong> {{ $case->identifying_marks ?? 'Not given' }}</span>
                </div>
                <a href="{{ route('cases.show', $case) }}" class="btn btn-outline btn-block" style="margin-top: 14px;">View case</a>
            </section>
            <a href="{{ route('matches.index') }}">← All my matches</a>
        </aside>
    </div>
@endsection
