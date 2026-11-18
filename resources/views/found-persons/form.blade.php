{{-- F7: one form for both "new post" ($post is null) and "edit post" --}}
@extends('layouts.app')

@section('title', $post ? 'Edit found person post' : 'Post a found person')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F7</span>
        <h1>{{ $post ? 'Edit found person post' : 'Post a found person' }}</h1>
        <p class="subtitle">Found someone who cannot say who they are? Post their details so their family can find them.</p>
    </div>

    <section class="card" style="max-width: 760px; margin: 0 auto;">
        <form method="POST" enctype="multipart/form-data" class="form"
              action="{{ $post ? route('found-persons.update', $post) : route('found-persons.store') }}">
            @csrf
            @if ($post)
                @method('PUT')
            @endif

            <label>Photo {{ $post ? '(leave empty to keep the current one)' : '' }}
                @if ($post)
                    <img src="{{ $post->photoUrl() }}" alt="Current photo" style="max-height: 140px; width: auto; border-radius: 8px;">
                @endif
                <input type="file" name="photo" accept="image/*" {{ $post ? '' : 'required' }}>
                <span class="muted">A clear face photo helps families recognise them. JPG, PNG or WEBP, max 4 MB.</span>
            </label>

            <label>Gender
                <select name="gender" required>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender }}" @selected(old('gender', $post->gender ?? 'unknown') === $gender)>{{ ucfirst($gender) }}</option>
                    @endforeach
                </select>
            </label>

            <label>Estimated age (leave empty if you can't guess)
                <input type="number" name="estimated_age" min="0" max="120" value="{{ old('estimated_age', $post->estimated_age ?? '') }}">
            </label>

            <label>Identifying marks
                <input type="text" name="identifying_marks" maxlength="255"
                       value="{{ old('identifying_marks', $post->identifying_marks ?? '') }}"
                       placeholder="e.g. scar on left cheek, red shirt">
            </label>

            <label>Description
                <textarea name="description" rows="4" minlength="10" required
                          placeholder="What do they say? Language spoken, condition, anything they remember...">{{ old('description', $post->description ?? '') }}</textarea>
            </label>

            <label>Where were they found?
                <input type="text" name="found_location" maxlength="255" required
                       value="{{ old('found_location', $post->found_location ?? '') }}"
                       placeholder="e.g. Kamalapur Railway Station, platform 3">
            </label>

            <label>Area / thana
                <select name="area_id">
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $post->area_id ?? '') == $area->id)>{{ $area->area_name }}</option>
                    @endforeach
                </select>
            </label>

            <label>When were they found?
                <input type="datetime-local" name="found_at" max="{{ now()->format('Y-m-d\TH:i') }}" required
                       value="{{ old('found_at', $post ? $post->found_at->format('Y-m-d\TH:i') : '') }}">
            </label>

            <label>Where are they now?
                <input type="text" name="current_location" maxlength="255"
                       value="{{ old('current_location', $post->current_location ?? '') }}"
                       placeholder="e.g. Dhaka Medical College Hospital, Ward 5">
            </label>

            @if ($post)
                <label>Status
                    <select name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $post->status) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <p class="muted">Families contact you through in-app messages. Your phone number is never shown.</p>

            <button class="btn">{{ $post ? 'Save changes' : 'Publish post' }}</button>
        </form>
    </section>
@endsection
