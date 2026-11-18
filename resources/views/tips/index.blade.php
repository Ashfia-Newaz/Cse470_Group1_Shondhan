@extends('layouts.app')

@section('title', 'Tips')

@section('content')
    <h1>Private tips for case #{{ $caseId }}</h1>
    <p><a href="{{ route('feedback.discussion', $caseId) }}">&larr; Back to discussion</a></p>

    @forelse ($tips as $tip)
        <div style="margin:.7rem 0;padding:.9rem;border:1px solid #ddd;border-radius:8px;">
            <strong>{{ $tip->senderName(auth()->user()) }}</strong>
            <small style="color:#777;"> &middot; {{ $tip->created_at->diffForHumans() }}</small>
            <span style="float:right;font-size:.8rem;text-transform:uppercase;">{{ $tip->status }}</span>
            <p style="white-space:pre-line;margin:.5rem 0;">{{ $tip->body }}</p>
            @if ($tip->location) <div><b>Location:</b> {{ $tip->location }}</div> @endif
            @if ($tip->contact) <div><b>Contact:</b> {{ $tip->contact }}</div> @endif

            <form method="POST" action="{{ route('feedback.tips.status', $tip) }}" style="margin-top:.5rem;">
                @csrf @method('PATCH')
                <select name="status">
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" @selected($tip->status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-small">Update</button>
            </form>
        </div>
    @empty
        <p style="color:#777;">No tips yet.</p>
    @endforelse
@endsection
