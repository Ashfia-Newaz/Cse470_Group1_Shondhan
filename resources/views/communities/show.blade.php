@extends('layouts.app')

@section('title', $community->name)

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F14</span>
        <h1>Communities</h1>
        <p class="subtitle">Join your area group to share updates and plan search drives.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>{{ $community->name }}</h2>
                    <span class="tag">Discussion</span>
                </div>
                <p class="muted" style="margin-top: 4px;">
                    {{ $community->area->area_name }} · {{ number_format($community->members_count) }} members · created by {{ $community->creator->name }}
                    · <a href="{{ route('drives.index', ['area' => $community->area_id]) }}">Search drives in {{ $community->area->area_name }}</a>
                </p>

                @if ($isMember)
                    <form method="POST" action="{{ route('discussions.store', $community) }}" class="inline-form" aria-label="New post">
                        @csrf
                        <label class="grow">
                            <span class="sr-only">Write a post</span>
                            <input type="text" name="body" value="{{ old('body') }}" placeholder="Share an update with the group" required>
                        </label>
                        <button class="btn">Post</button>
                    </form>
                @else
                    <div class="inline-form">
                        @auth
                            <form method="POST" action="{{ route('communities.join', $community) }}" class="inline">
                                @csrf
                                <button class="btn">Join to post</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn">Log in to post</a>
                        @endauth
                    </div>
                @endif

                @forelse ($discussions as $discussion)
                    <article class="post">
                        <div class="post-author">{{ $discussion->author->name }} <span class="post-time">· {{ $discussion->created_at->diffForHumans() }}</span></div>
                        <p class="post-body">{{ $discussion->body }}</p>
                        <a href="{{ route('discussions.show', $discussion) }}" class="strong-link">
                            {{ $discussion->replies_count }} {{ \Illuminate\Support\Str::plural('reply', $discussion->replies_count) }}
                        </a>
                    </article>
                @empty
                    <p class="empty">No posts yet. Start the conversation.</p>
                @endforelse

                @if ($community->isCreator(auth()->user()))
                    <div class="item">
                        <form method="POST" action="{{ route('communities.destroy', $community) }}"
                              onsubmit="return confirm('Delete this community and all its posts?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-small">Delete community</button>
                        </form>
                    </div>
                @endif
            </section>
        </div>

        <aside class="layout-side">
            @include('communities._sidebar')
        </aside>
    </div>
@endsection
