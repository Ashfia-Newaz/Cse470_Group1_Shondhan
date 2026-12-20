@extends('layouts.app')

@section('title', $case->full_name)

@section('content')
    <h1>{{ $case->full_name }}</h1>
    @if ($case->photoUrl())
        <img src="{{ $case->photoUrl() }}" alt="Photo of {{ $case->full_name }}" style="max-height: 260px; width: auto; border-radius: 8px;">
    @endif
    <p><strong>Status:</strong> {{ ucfirst($case->status) }}</p>
    <p><strong>Age:</strong> {{ $case->age }}</p>
    <p><strong>Gender:</strong> {{ ucfirst($case->gender) }}</p>
    <p><strong>Description:</strong> {{ $case->description ?? 'Not given' }}</p>
    <p><strong>Identifying marks:</strong> {{ $case->identifying_marks ?? 'Not given' }}</p>
    <p><strong>Last seen area:</strong> {{ $case->area->area_name ?? 'Unknown' }}</p>
    <p><strong>Exact location:</strong> {{ $case->last_seen_location ?? 'Not given' }}</p>
    <p><strong>Last seen at:</strong> {{ $case->last_seen_at->format('d M Y, h:i A') }}</p>
    <p><strong>GD number:</strong> {{ $case->gd_number ?? 'Not filed' }}</p>

    {{-- F1: edit and delete --}}
    @if ($case->canBeEditedBy(auth()->user()))
        <a href="{{ route('cases.edit', $case) }}" class="btn btn-outline">Edit case</a>
    @endif
    @if ($case->canBeDeletedBy(auth()->user()))
        <form method="POST" action="{{ route('cases.destroy', $case) }}" style="display: inline;"
              onsubmit="return confirm('Delete this case? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete case</button>
        </form>
    @endif

    {{-- F4: poster, and a direct way to report a sighting (F6) --}}
    @if ($case->canHavePoster())
        <a href="{{ route('cases.poster', $case) }}" class="btn" target="_blank">Print poster</a>
        <a href="{{ route('sightings.create', ['case' => $case->id]) }}" class="btn btn-outline">Report a sighting</a>
    @endif

    {{-- F5: reunion story --}}
    @if ($case->reunionStory?->canBeViewedBy(auth()->user()))
        <a href="{{ route('stories.show', $case->reunionStory) }}" class="btn">Read the reunion story</a>
    @elseif ($case->canHaveStoryBy(auth()->user()))
        <a href="{{ route('stories.create', $case) }}" class="btn">Share your reunion story</a>
    @endif

    {{-- F8 (Member 2): likely matches, for the family, officials and admins --}}
    @if ($case->canBeUpdatedBy(auth()->user()))
        <a href="{{ route('matches.case', $case) }}" class="btn btn-outline">View matches</a>
    @endif

    {{-- F3: buttons for the reporter to move the case forward --}}
    @if ($case->canBeUpdatedBy(auth()->user()) && count($case->ownerNextStatuses()) > 0)
        <h2>Update case status</h2>
        @foreach ($case->ownerNextStatuses() as $next)
            <form method="POST" action="{{ route('cases.status', $case) }}" style="display: inline;">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $next }}">
                <button type="submit">Mark as {{ $next }}</button>
            </form>
        @endforeach
    @endif

    {{-- F3: case timeline --}}
    <h2>Case timeline</h2>
    @forelse ($case->statusHistories as $step)
        <p>
            {{ $step->changed_at->format('d M Y, h:i A') }}:
            @if ($step->previous_status)
                {{ ucfirst($step->previous_status) }} → {{ ucfirst($step->new_status) }}
            @else
                Reported as {{ ucfirst($step->new_status) }}
            @endif
            by {{ $step->changer->name ?? 'Unknown' }}
        </p>
    @empty
        <p>No status changes yet.</p>
    @endforelse

    <p><a href="{{ route('feedback.discussion', $case->id) }}">Comments and tips</a></p>
    @if ($case->canBeUpdatedBy(auth()->user()))
       <p><a href="{{ route('feedback.tips.index', $case->id) }}">View tips for this case</a></p>
    @endif
    <a href="{{ route('cases.index') }}">← Back to all cases</a>



@endsection
