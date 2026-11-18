@extends('layouts.app')

@section('title', 'Verification requests')

@section('content')
    <h1>Pending verification requests ({{ $pending->count() }})</h1>

    @forelse ($pending as $v)
        <div style="margin:.8rem 0;padding:1rem;border:1px solid #ddd;border-radius:8px;">
            <strong>{{ $v->user->name }}</strong> ({{ $v->user->email }})<br>
            {{ $v->designation }}, {{ $v->organization }}<br>
            ID number: {{ $v->id_number }}<br>
            @if ($v->note) Note: {{ $v->note }}<br> @endif
            <a href="{{ route('verification.proof', $v) }}" target="_blank">View ID photo</a>

            <div style="display:flex;gap:1rem;margin-top:.7rem;align-items:flex-start;">
                <form method="POST" action="{{ route('verification.approve', $v) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-small">Approve</button>
                </form>
                <form method="POST" action="{{ route('verification.reject', $v) }}">
                    @csrf @method('PATCH')
                    <input type="text" name="admin_note" placeholder="Reason for rejecting" required>
                    <button class="btn btn-small">Reject</button>
                </form>
            </div>
        </div>
    @empty
        <p style="color:#777;">No pending requests.</p>
    @endforelse

    <h2 style="margin-top:2rem;">Recently reviewed</h2>
    @foreach ($reviewed as $v)
        <div style="padding:.4rem 0;border-bottom:1px solid #eee;">
            {{ $v->user->name }}: <strong>{{ ucfirst($v->status) }}</strong>
            <small style="color:#777;">by {{ $v->reviewer?->name ?? 'unknown' }}, {{ $v->reviewed_at?->diffForHumans() }}</small>
        </div>
    @endforeach
@endsection
