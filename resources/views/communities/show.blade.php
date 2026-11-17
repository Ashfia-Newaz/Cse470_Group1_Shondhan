@extends('layouts.app')

@section('title', $community->name)

@section('content')
    <div class="page-head">
        <div>
            <span class="badge">{{ $community->area }}</span>
            <h1>{{ $community->name }}</h1>
            <p class="muted">{{ $community->description }}</p>
            <p class="meta">{{ $community->members_count }} members · created by {{ $community->creator->name }}</p>
        </div>
        <div class="actions">
            @auth
                @if ($isMember)
                    @unless ($community->isCreator(auth()->user()))
                        <form method="POST" action="{{ route('communities.leave', $community) }}">
                            @csrf
                            <button class="btn btn-ghost">Leave</button>
                        </form>
                    @endunless
                @else
                    <form method="POST" action="{{ route('communities.join', $community) }}">
                        @csrf
                        <button class="btn">Join community</button>
                    </form>
                @endif
                @if ($community->isCreator(auth()->user()))
                    <form method="POST" action="{{ route('communities.destroy', $community) }}"
                          onsubmit="return confirm('Delete this community and all its discussions?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger">Delete</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn">Log in to join</a>
            @endauth
        </div>
    </div>

    @if ($isMember)
        <div class="card">
            <h3>Start a discussion</h3>
            <form method="POST" action="{{ route('discussions.store', $community) }}" class="form">
                @csrf
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Title" required>
                <textarea name="body" rows="3" placeholder="What do you want to share?" required>{{ old('body') }}</textarea>
                <button class="btn">Post</button>
            </form>
        </div>
    @endif

    <h2>Discussions</h2>
    @forelse ($discussions as $discussion)
        <a href="{{ route('discussions.show', $discussion) }}" class="card card-link">
            <h3>{{ $discussion->title }}</h3>
            <p class="muted">{{ \Illuminate\Support\Str::limit($discussion->body, 140) }}</p>
            <p class="meta">{{ $discussion->author->name }} · {{ $discussion->created_at->diffForHumans() }} · {{ $discussion->replies_count }} replies</p>
        </a>
    @empty
        <p class="muted">No discussions yet.</p>
    @endforelse
@endsection
