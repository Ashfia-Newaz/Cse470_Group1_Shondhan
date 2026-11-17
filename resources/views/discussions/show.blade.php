@extends('layouts.app')

@section('title', $discussion->title)

@section('content')
    <p><a href="{{ route('communities.show', $discussion->community) }}">← {{ $discussion->community->name }}</a></p>

    <div class="card">
        <div class="page-head">
            <h1>{{ $discussion->title }}</h1>
            @if ($discussion->canBeDeletedBy(auth()->user()))
                <form method="POST" action="{{ route('discussions.destroy', $discussion) }}"
                      onsubmit="return confirm('Delete this discussion?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-small btn-danger">Delete</button>
                </form>
            @endif
        </div>
        <p class="meta">{{ $discussion->author->name }} · {{ $discussion->created_at->diffForHumans() }}</p>
        <p class="body-text">{{ $discussion->body }}</p>
    </div>

    <h2>Replies ({{ $discussion->replies->count() }})</h2>
    @forelse ($discussion->replies as $reply)
        <div class="card reply">
            <p class="meta">{{ $reply->author->name }} · {{ $reply->created_at->diffForHumans() }}</p>
            <p class="body-text">{{ $reply->body }}</p>
        </div>
    @empty
        <p class="muted">No replies yet.</p>
    @endforelse

    @if ($isMember)
        <form method="POST" action="{{ route('discussions.reply', $discussion) }}" class="card form">
            @csrf
            <textarea name="body" rows="3" placeholder="Write a reply" required></textarea>
            <button class="btn">Reply</button>
        </form>
    @else
        <p class="muted">Join this community to reply.</p>
    @endif
@endsection
