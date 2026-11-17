@extends('layouts.app')

@section('title', 'Missing Cases')

@section('content')
    <h1>Missing Cases</h1>

    <a href="{{ route('cases.create') }}">+ Report a missing person</a>

    @forelse ($cases as $case)
        <div style="border: 1px solid #ccc; padding: 10px; margin: 10px 0;">
            <h3><a href="{{ route('cases.show', $case) }}">{{ $case->full_name }}</a></h3>
            <p>{{ $case->age }} years, {{ ucfirst($case->gender) }}</p>
            <p>Last seen: {{ $case->last_seen_area }} on {{ $case->last_seen_at->format('d M Y, h:i A') }}</p>
            <p>Status: {{ ucfirst($case->status) }}</p>
        </div>
    @empty
        <p>No cases reported yet.</p>
    @endforelse
@endsection