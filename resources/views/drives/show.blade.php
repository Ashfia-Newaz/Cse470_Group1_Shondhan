@extends('layouts.app')

@section('title', $drive->title)

@section('content')
    <div class="page-head">
        <div>
            <span class="badge">{{ $drive->area }}</span>
            <span class="status status-{{ $drive->status }}">{{ ucfirst($drive->status) }}</span>
            <h1>{{ $drive->title }}</h1>
            <p class="meta">
                {{ $drive->drive_date->format('l, d M Y') }}
                @if ($drive->meeting_point) · Meet at {{ $drive->meeting_point }} @endif
                · Organised by {{ $drive->organizer->name }}
            </p>
            <p class="muted">{{ $drive->description }}</p>
        </div>
        <div class="actions">
            @auth
                @if ($isVolunteer)
                    <form method="POST" action="{{ route('drives.withdraw', $drive) }}">
                        @csrf
                        <button class="btn btn-ghost">Withdraw</button>
                    </form>
                @elseif (! $isOrganizer && $drive->status !== 'completed')
                    <form method="POST" action="{{ route('drives.volunteer', $drive) }}">
                        @csrf
                        <button class="btn">Volunteer</button>
                    </form>
                @endif
                @if ($isOrganizer)
                    <form method="POST" action="{{ route('drives.destroy', $drive) }}"
                          onsubmit="return confirm('Delete this search drive?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger">Delete</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn">Log in to volunteer</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h3>Progress: {{ $progress }}%</h3>
        <div class="progress"><span style="width: {{ $progress }}%"></span></div>
    </div>

    <h2>Zones</h2>
    <table class="table">
        <thead>
            <tr><th>Zone</th><th>Assigned volunteer</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($drive->zones as $zone)
                <tr>
                    <td>{{ $zone->name }}</td>
                    <td>
                        @if ($isOrganizer)
                            <form method="POST" action="{{ route('zones.assign', $zone) }}" class="inline">
                                @csrf @method('PATCH')
                                <select name="assigned_to" onchange="this.form.submit()">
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
                            <span class="status status-completed">Covered</span>
                            <span class="meta">{{ $zone->covered_at->diffForHumans() }}</span>
                        @else
                            <span class="status status-planned">Not covered</span>
                        @endif
                    </td>
                    <td>
                        @if ($zone->canBeMarkedBy(auth()->user()))
                            <form method="POST" action="{{ route('zones.toggle', $zone) }}" class="inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-small {{ $zone->is_covered ? 'btn-ghost' : '' }}">
                                    {{ $zone->is_covered ? 'Undo' : 'Mark covered' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Volunteers ({{ $drive->volunteers->count() }})</h2>
    @if ($drive->volunteers->isEmpty())
        <p class="muted">No volunteers yet.</p>
    @else
        <ul class="chips">
            @foreach ($drive->volunteers as $volunteer)
                <li>{{ $volunteer->name }}</li>
            @endforeach
        </ul>
    @endif
@endsection
