@extends('layouts.app')

@section('title', 'Match suggestions')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F8</span>
        <h1>Match suggestions</h1>
        <p class="subtitle">
            @if (auth()->user()->isOfficial() || auth()->user()->isAdmin())
                Likely matches for every open case, highest score first.
            @else
                Likely matches for the cases you reported, highest score first.
            @endif
        </p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>{{ ucfirst($status) }} matches</h2>
                    <span class="tag">{{ $matches->total() }} {{ \Illuminate\Support\Str::plural('match', $matches->total()) }}</span>
                </div>

                @forelse ($matches as $match)
                    @include('matches._card', ['match' => $match])
                    <a href="{{ route('matches.case', $match->case_id) }}" class="muted" style="display: block; margin: -6px 0 12px;">All matches for {{ $match->missingCase->full_name }} →</a>
                @empty
                    <p class="empty">No {{ $status }} matches yet.</p>
                @endforelse

                {{ $matches->links('pagination::simple-default') }}
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Filter</h2>
                <form method="GET" class="form">
                    <label>Status
                        <select name="status">
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">Apply</button>
                </form>
            </section>

            <section class="card">
                <h2 class="side-title">How the score works</h2>
                <div class="facts">
                    <span><strong>Found person</strong> (out of 100): gender 25, age within 3 years 25, same area 20, matching marks 15, found within 30 days 15. Shown from 50.</span>
                    <span><strong>Sighting</strong> (out of 100): same area 50, seen soon after going missing 50.</span>
                </div>
            </section>
        </aside>
    </div>
@endsection
