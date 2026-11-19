@extends('layouts.app')

@section('title', 'Missing Cases')

@section('content')
    <h1>Missing Cases</h1>

    @forelse ($cases as $case)
        <div style="border: 1px solid #ccc; padding: 10px; margin: 10px 0;">
            @if ($case->photoUrl())
                <img src="{{ $case->photoUrl() }}" alt="Photo of {{ $case->full_name }}" style="max-height: 120px; width: auto; border-radius: 6px;">
            @endif
            <h3>{{ $case->full_name }} ({{ $case->age }}, {{ ucfirst($case->gender) }})</h3>
            <p><strong>Status:</strong> {{ ucfirst($case->status) }}</p>
            <p>Last seen: {{ $case->area->area_name ?? 'Unknown' }} on {{ $case->last_seen_at->format('d M Y, h:i A') }}</p>
            <p>Reported: {{ $case->created_at->diffForHumans() }}</p>
            <a href="{{ route('cases.show', $case) }}">View full details</a>
        </div>
    @empty
        <p>No cases yet.</p>
    @endforelse
@endsection