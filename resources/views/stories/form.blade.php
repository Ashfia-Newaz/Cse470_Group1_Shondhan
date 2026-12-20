@extends('layouts.app')

@section('title', 'Share Your Reunion Story')

@section('content')
    <div class="card" style="max-width: 640px; margin: 0 auto;">
        <h1>Share your reunion story</h1>
        <p class="subtitle" style="margin-top: 8px;">
            Tell others how {{ $case->full_name }} was found. An admin checks every story before it becomes public.
        </p>

        @if ($story?->status === 'rejected')
            <div class="alert alert-error" style="margin: 16px 0 0;">Reason it was not approved: {{ $story->rejection_reason }}</div>
        @endif

        <form method="POST" action="{{ route('stories.store', $case) }}" class="form">
            @csrf
            <label>Title
                <input type="text" name="title" value="{{ old('title', $story?->title) }}" minlength="5" maxlength="150" required>
            </label>
            <label>Your story
                <textarea name="content" rows="10" minlength="30" maxlength="5000" required>{{ old('content', $story?->content) }}</textarea>
            </label>
            <p class="muted">Please don't include phone numbers or your home address.</p>
            <div>
                <button class="btn">Send for approval</button>
                <a href="{{ route('cases.show', $case) }}" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
