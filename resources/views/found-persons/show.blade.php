@extends('layouts.app')

@section('title', 'Found person')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F7</span>
        <h1>Found at {{ $post->found_location }}</h1>
        <p class="subtitle">Posted by {{ $post->reporter->name }} · {{ $post->created_at->diffForHumans() }}</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Do you know this person?</h2>
                    <span class="badge">{{ $post->status === 'open' ? 'Looking for family' : ucfirst($post->status) }}</span>
                </div>
                <img src="{{ $post->photoUrl() }}" alt="Found person photo"
                     style="max-width: 100%; max-height: 460px; border-radius: 8px; margin-top: 14px;">
                <p class="post-body" style="margin-top: 14px;">{{ $post->description }}</p>
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Details</h2>
                <div class="facts">
                    <span><strong>Gender:</strong> {{ ucfirst($post->gender) }}</span>
                    <span><strong>Age:</strong> {{ $post->ageLabel() }}</span>
                    <span><strong>Marks:</strong> {{ $post->identifying_marks ?? 'Not given' }}</span>
                    <span><strong>Found at:</strong> {{ $post->found_location }}</span>
                    <span><strong>Area:</strong> {{ $post->area->area_name ?? 'Not given' }}</span>
                    <span><strong>Found on:</strong> {{ $post->found_at->format('d M Y, h:i A') }}</span>
                    <span><strong>Now at:</strong> {{ $post->current_location ?? 'Not given' }}</span>
                </div>
                <p class="muted" style="margin-top: 14px;">If you know this person, message the poster in the app. Phone numbers are never shown.</p>
            </section>

            @if ($post->isReporter(auth()->user()))
                <a href="{{ route('found-persons.edit', $post) }}" class="btn btn-outline btn-block">Edit or change status</a>
                <form method="POST" action="{{ route('found-persons.destroy', $post) }}"
                      onsubmit="return confirm('Delete this post?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-block">Delete post</button>
                </form>
            @endif

            <a href="{{ route('found-persons.index') }}">← All found persons</a>
        </aside>
    </div>
@endsection
