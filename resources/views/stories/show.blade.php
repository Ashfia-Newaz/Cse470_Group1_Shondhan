@extends('layouts.app')

@section('title', $story->title)

@section('content')
    <article class="card" style="max-width: 760px; margin: 0 auto;">
        @if ($story->status === 'pending')
            <span class="badge badge-ongoing">Waiting for approval</span>
        @elseif ($story->status === 'rejected')
            <div class="alert alert-error">
                This story was not approved. Reason: {{ $story->rejection_reason }}
            </div>
        @endif

        <h1 style="margin: 10px 0 8px; overflow-wrap: anywhere;">{{ $story->title }}</h1>
        <p class="muted">
            By {{ $story->author->name }} on {{ ($story->approved_at ?? $story->created_at)->format('d M Y') }} ·
            <a href="{{ route('cases.show', $story->missingCase) }}">{{ $story->missingCase->full_name }}'s case</a>
        </p>
        <div class="post-body" style="margin-top: 18px; font-size: 16px; line-height: 1.7; overflow-wrap: anywhere;">{{ $story->content }}</div>

        <div style="display: flex; gap: 10px; margin-top: 24px; flex-wrap: wrap;">
            @if ($story->missingCase->canHaveStoryBy(auth()->user()))
                <a href="{{ route('stories.create', $story->missingCase) }}" class="btn btn-outline">Edit story</a>
            @endif
            @if ($story->canBeDeletedBy(auth()->user()))
                <form method="POST" action="{{ route('stories.destroy', $story) }}" class="inline"
                      onsubmit="return confirm('Delete this story? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger">Delete story</button>
                </form>
            @endif
        </div>
    </article>
@endsection
