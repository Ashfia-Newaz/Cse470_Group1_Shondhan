@extends('layouts.app')

@section('title', $discussion->community->name)

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F14</span>
        <h1>Discussion</h1>
        <p class="subtitle"><a href="{{ route('communities.show', $discussion->community) }}">← Back to {{ $discussion->community->name }}</a></p>
    </div>

    <section class="card" style="max-width: 800px;">
        <div class="card-head">
            <h2>{{ $discussion->community->name }}</h2>
            @if ($discussion->canBeDeletedBy(auth()->user()))
                <form method="POST" action="{{ route('discussions.destroy', $discussion) }}"
                      onsubmit="return confirm('Delete this post?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-small">Delete post</button>
                </form>
            @else
                <span class="tag">Discussion</span>
            @endif
        </div>

        <article class="post" style="margin-top: 14px;">
            <div class="post-author">{{ $discussion->author->name }} <span class="post-time">· {{ $discussion->created_at->diffForHumans() }}</span></div>
            <p class="post-body">{{ $discussion->body }}</p>
            <span class="strong-link">{{ $discussion->replies->count() }} {{ \Illuminate\Support\Str::plural('reply', $discussion->replies->count()) }}</span>
        </article>

        @foreach ($discussion->replies as $reply)
            <article class="post" style="padding-left: 20px;">
                <div class="post-author">{{ $reply->author->name }} <span class="post-time">· {{ $reply->created_at->diffForHumans() }}</span></div>
                <p class="post-body">{{ $reply->body }}</p>
            </article>
        @endforeach

        @if ($isMember)
            <form method="POST" action="{{ route('discussions.reply', $discussion) }}" class="inline-form" aria-label="Reply">
                @csrf
                <label class="grow">
                    <span class="sr-only">Write a reply</span>
                    <input type="text" name="body" placeholder="Write a reply" required>
                </label>
                <button class="btn">Reply</button>
            </form>
        @else
            <p class="empty">Join this community to reply.</p>
        @endif
    </section>
@endsection
