@extends('layouts.app')

@section('title', $case->full_name)

@section('content')
    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif

    <h1>{{ $case->full_name }}</h1>
    <p><strong>Status:</strong> {{ ucfirst($case->status) }}</p>
    <p><strong>Age:</strong> {{ $case->age }}</p>
    <p><strong>Gender:</strong> {{ ucfirst($case->gender) }}</p>
    <p><strong>Description:</strong> {{ $case->description ?? 'Not given' }}</p>
    <p><strong>Identifying marks:</strong> {{ $case->identifying_marks ?? 'Not given' }}</p>
    <p><strong>Last seen area:</strong> {{ $case->last_seen_area }}</p>
    <p><strong>Exact location:</strong> {{ $case->last_seen_location ?? 'Not given' }}</p>
    <p><strong>Last seen at:</strong> {{ $case->last_seen_at->format('d M Y, h:i A') }}</p>
    <p><strong>GD number:</strong> {{ $case->gd_number ?? 'Not filed' }}</p>

    <a href="{{ route('cases.index') }}">← Back to all cases</a>
@endsection