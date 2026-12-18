@extends('layouts.app')

@section('title', 'Edit Case')

@section('content')
    <h1>Edit Case: {{ $case->full_name }}</h1>

    <form method="POST" action="{{ route('cases.update', $case) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <p>
            <label>Full name</label><br>
            <input type="text" name="full_name" value="{{ old('full_name', $case->full_name) }}" required>
        </p>

        <p>
            <label>Age</label><br>
            <input type="number" name="age" value="{{ old('age', $case->age) }}" min="0" max="120" required>
        </p>

        <p>
            <label>Gender</label><br>
            <select name="gender" required>
                <option value="">Select</option>
                <option value="male" @selected(old('gender', $case->gender) == 'male')>Male</option>
                <option value="female" @selected(old('gender', $case->gender) == 'female')>Female</option>
                <option value="other" @selected(old('gender', $case->gender) == 'other')>Other</option>
            </select>
        </p>

        <p>
            <label>New photo (leave empty to keep the current one)</label><br>
            @if ($case->photoUrl())
                <img src="{{ $case->photoUrl() }}" alt="Current photo of {{ $case->full_name }}" style="max-height: 120px; width: auto; border-radius: 6px;"><br>
            @endif
            <input type="file" name="photo" accept="image/*">
        </p>

        <p>
            <label>Description (clothes, height, etc.)</label><br>
            <textarea name="description" rows="3">{{ old('description', $case->description) }}</textarea>
        </p>

        <p>
            <label>Identifying marks (scars, birthmarks)</label><br>
            <textarea name="identifying_marks" rows="2">{{ old('identifying_marks', $case->identifying_marks) }}</textarea>
        </p>

        <p>
            <label>Last seen area / thana</label><br>
            <select name="area_id" required>
                <option value="">Choose an area</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected(old('area_id', $case->area_id) == $area->id)>{{ $area->area_name }}</option>
                @endforeach
            </select>
        </p>

        <p>
            <label>Exact last seen location</label><br>
            <input type="text" name="last_seen_location" value="{{ old('last_seen_location', $case->last_seen_location) }}">
        </p>

        <p>
            <label>Last seen date and time</label><br>
            <input type="datetime-local" name="last_seen_at" value="{{ old('last_seen_at', $case->last_seen_at->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
        </p>

        <p>
            <label>GD number (if filed with police)</label><br>
            <input type="text" name="gd_number" value="{{ old('gd_number', $case->gd_number) }}">
        </p>

        <button type="submit">Save Changes</button>
        <a href="{{ route('cases.show', $case) }}">Cancel</a>
    </form>
@endsection
