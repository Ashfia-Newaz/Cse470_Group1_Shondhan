@extends('layouts.app')

@section('title', $drive->title)

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F15</span>
        <h1>{{ $drive->title }}</h1>
        <div class="badges">
            <span class="badge badge-{{ $drive->status }}">{{ ucfirst($drive->status) }}</span>
            <span class="badge">{{ $drive->area->area_name }}</span>
        </div>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Zones</h2>
                    <span class="tag">{{ $progress }}% covered</span>
                </div>
                <div class="progress"><span style="width: {{ $progress }}%"></span></div>

                <table class="table" style="margin-top: 12px;">
                    <thead>
                        <tr><th>Zone</th><th>Volunteer</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($drive->zones as $zone)
                            <tr>
                                <td><strong>{{ $zone->name }}</strong></td>
                                <td>
                                    @if ($isOrganizer)
                                        <form method="POST" action="{{ route('zones.assign', $zone) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <select name="assigned_to" onchange="this.form.submit()" aria-label="Assign volunteer to {{ $zone->name }}">
                                                <option value="">Unassigned</option>
                                                @foreach ($drive->volunteers as $volunteer)
                                                    <option value="{{ $volunteer->id }}" @selected($zone->assigned_to == $volunteer->id)>{{ $volunteer->name }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        {{ $zone->assignee->name ?? 'Unassigned' }}
                                    @endif
                                </td>
                                <td>
                                    @if ($zone->is_covered)
                                        <span class="badge badge-completed">Covered</span>
                                        <div class="muted">{{ $zone->covered_at->diffForHumans() }}</div>
                                    @else
                                        <span class="badge badge-planned">Not covered</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    @if ($zone->canBeMarkedBy(auth()->user()))
                                        <form method="POST" action="{{ route('zones.toggle', $zone) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-small {{ $zone->is_covered ? 'btn-outline' : '' }}">
                                                {{ $zone->is_covered ? 'Undo' : 'Mark covered' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Drive details</h2>
                <div class="facts">
                    <span><strong>Date:</strong> {{ $drive->drive_date->format('l, d M Y') }}</span>
                    @if ($drive->meeting_point)
                        <span><strong>Meet at:</strong> {{ $drive->meeting_point }}</span>
                    @endif
                    <span><strong>Organiser:</strong> {{ $drive->organizer->name }}</span>
                </div>
                @if ($drive->description)
                    <p style="margin-top: 12px;">{{ $drive->description }}</p>
                @endif

                <div style="margin-top: 16px;">
                    @auth
                        @if ($isVolunteer)
                            <form method="POST" action="{{ route('drives.withdraw', $drive) }}">
                                @csrf
                                <button class="btn btn-outline btn-block">Withdraw</button>
                            </form>
                        @elseif (! $isOrganizer && $drive->status !== 'completed')
                            <form method="POST" action="{{ route('drives.volunteer', $drive) }}">
                                @csrf
                                <button class="btn btn-block">Volunteer</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-block">Log in to volunteer</a>
                    @endauth
                </div>
            </section>

            <section class="card">
                <h2 class="side-title">Volunteers ({{ $drive->volunteers->count() }})</h2>
                @if ($drive->volunteers->isEmpty())
                    <p class="muted" style="margin-top: 6px;">No volunteers yet.</p>
                @else
                    <ul class="chips">
                        @foreach ($drive->volunteers as $volunteer)
                            <li>{{ $volunteer->name }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($isOrganizer)
                <form method="POST" action="{{ route('drives.destroy', $drive) }}"
                      onsubmit="return confirm('Delete this search drive?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-block">Delete drive</button>
                </form>
            @endif

            <a href="{{ route('drives.index') }}">← All search drives</a>
        </aside>
    </div>
@endsection
