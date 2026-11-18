@extends('layouts.app')

@section('title', 'Verify Cases')

@section('content')
    <h1>Pending Case Reports</h1>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <p style="color: red;">{{ $errors->first() }}</p>
    @endif

    @forelse ($cases as $case)
        <div style="border: 1px solid #ccc; padding: 10px; margin: 10px 0;">
            <h3>{{ $case->full_name }} ({{ $case->age }}, {{ ucfirst($case->gender) }})</h3>
            <p>Last seen: {{ $case->last_seen_area }} on {{ $case->last_seen_at->format('d M Y, h:i A') }}</p>
            <p>GD number: {{ $case->gd_number ?? 'Not filed' }}</p>
            <p>Reported: {{ $case->created_at->diffForHumans() }}</p>
            <a href="{{ route('cases.show', $case) }}">View full details</a>

            <form method="POST" action="{{ route('verify.approve', $case) }}" style="margin-top: 10px;">
                @csrf
                @method('PATCH')
                <button type="submit">Approve</button>
            </form>

            <form method="POST" action="{{ route('verify.reject', $case) }}" style="margin-top: 10px;">
                @csrf
                @method('PATCH')
                <input type="text" name="rejection_reason" placeholder="Reason for rejecting" required>
                <button type="submit">Reject</button>
            </form>
        </div>
    @empty
        <p>No pending cases right now.</p>
    @endforelse
@endsection