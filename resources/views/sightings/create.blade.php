@extends('layouts.app')

@section('title', 'Report a sighting')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F6</span>
        <h1>Report a sighting</h1>
        <p class="subtitle">Saw someone who may be a missing person? Tell us where and when.</p>
    </div>

    <section class="card" style="max-width: 760px; margin: 0 auto;">
        <form method="POST" action="{{ route('sightings.store') }}" enctype="multipart/form-data" class="form">
            @csrf

            <label>Which missing person did you see?
                <select name="missing_case_id" required>
                    <option value="">Choose a case</option>
                    @foreach ($cases as $case)
                        <option value="{{ $case->id }}" @selected(old('missing_case_id', $selectedCase) == $case->id)>
                            {{ $case->full_name }} ({{ $case->age }}, last seen in {{ $case->last_seen_area }})
                        </option>
                    @endforeach
                </select>
            </label>

            @include('sightings._map-picker')

            <label>Place name
                <input type="text" name="location_text" id="location_text" maxlength="255"
                       value="{{ old('location_text') }}" placeholder="Filled from the pin, or type e.g. Farmgate bus stand">
            </label>

            <label>Area / thana
                <select name="area_id">
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id') == $area->id)>{{ $area->area_name }}</option>
                    @endforeach
                </select>
            </label>

            <label>When did you see them?
                <input type="datetime-local" name="seen_at" value="{{ old('seen_at') }}"
                       max="{{ now()->format('Y-m-d\TH:i') }}" required>
            </label>

            <label>Photo (optional, JPG, PNG or WEBP, max 4 MB)
                <input type="file" name="photo" accept="image/*">
            </label>

            <label>What did you see?
                <textarea name="description" rows="4" minlength="10" required
                          placeholder="Clothes, who they were with, which way they were going...">{{ old('description') }}</textarea>
            </label>

            <button class="btn">Submit sighting</button>
        </form>
    </section>
@endsection
