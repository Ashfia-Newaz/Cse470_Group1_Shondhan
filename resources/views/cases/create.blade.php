@extends('layouts.app')

@section('title', 'Report Missing Person')

@section('content')
    <h1>Report a Missing Person</h1>

    @if ($errors->any())
        <div style="color: red;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('cases.store') }}">
        @csrf

        <p>
            <label>Full name</label><br>
            <input type="text" name="full_name" value="{{ old('full_name') }}" required>
        </p>

        <p>
            <label>Age</label><br>
            <input type="number" name="age" value="{{ old('age') }}" min="0" max="120" required>
        </p>

        <p>
            <label>Gender</label><br>
            <select name="gender" required>
                <option value="">Select</option>
                <option value="male" @selected(old('gender') == 'male')>Male</option>
                <option value="female" @selected(old('gender') == 'female')>Female</option>
                <option value="other" @selected(old('gender') == 'other')>Other</option>
            </select>
        </p>

        <p>
            <label>Description (clothes, height, etc.)</label><br>
            <textarea name="description" rows="3">{{ old('description') }}</textarea>
        </p>

        <p>
            <label>Identifying marks (scars, birthmarks)</label><br>
            <textarea name="identifying_marks" rows="2">{{ old('identifying_marks') }}</textarea>
        </p>

        <p>
            <label>Last seen area / thana</label><br>
            <input type="text" name="last_seen_area" value="{{ old('last_seen_area') }}" required>
        </p>

        <p>
            <label>Exact last seen location</label><br>
            <input type="text" name="last_seen_location" value="{{ old('last_seen_location') }}">
        </p>

        <p>
            <label>Last seen date and time</label><br>
            <input type="datetime-local" name="last_seen_at" value="{{ old('last_seen_at') }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
        </p>

        <p>
            <label>GD number (if filed with police)</label><br>
            <input type="text" name="gd_number" value="{{ old('gd_number') }}">
        </p>

        <button type="submit">Submit Report</button>
    </form>
@endsection