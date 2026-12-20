@extends('layouts.app')

@section('title', 'Review Stories')

@section('content')
    <div class="page-head">
        <h1>Stories waiting for approval</h1>
        <p class="subtitle">Check for phone numbers, addresses and false claims before approving.</p>
    </div>

    @forelse ($stories as $story)
        <article class="card" style="margin-bottom: 18px;">
            <h2 style="overflow-wrap: anywhere;">{{ $story->title }}</h2>
            <p class="muted">
                By {{ $story->author->name }} ·
                <a href="{{ route('cases.show', $story->missingCase) }}">{{ $story->missingCase->full_name }}'s case</a>
            </p>
            <div class="post-body" style="margin: 12px 0 16px; overflow-wrap: anywhere;">{{ $story->content }}</div>

            <form method="POST" action="{{ route('stories.approve', $story) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-small">Approve</button>
            </form>
            <form method="POST" action="{{ route('stories.reject', $story) }}" class="inline-form">
                @csrf
                @method('PATCH')
                <input type="text" name="rejection_reason" class="grow" style="width: auto;" maxlength="500"
                       placeholder="Reason for rejecting" aria-label="Reason for rejecting" required>
                <button class="btn btn-danger btn-small">Reject</button>
            </form>
        </article>
    @empty
        <div class="card muted">No stories are waiting.</div>
    @endforelse
@endsection
