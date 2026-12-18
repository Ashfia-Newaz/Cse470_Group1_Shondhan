{{-- F6: one form for both "report a sighting" ($sighting is null) and "edit sighting" --}}
@extends('layouts.app')

@section('title', $sighting ? 'Edit sighting' : 'Report a sighting')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F6</span>
        <h1>{{ $sighting ? 'Edit sighting' : 'Report a sighting' }}</h1>
        <p class="subtitle">Saw someone who may be a missing person? Tell us where and when.</p>
    </div>

    <section class="card" style="max-width: 760px; margin: 0 auto;">
        <form method="POST" enctype="multipart/form-data" class="form"
              action="{{ $sighting ? route('sightings.update', $sighting) : route('sightings.store') }}">
            @csrf
            @if ($sighting)
                @method('PUT')
            @endif

            <label>Which missing person did you see?
                @if ($sighting)
                    <input type="hidden" name="case_id" value="{{ $sighting->case_id }}">
                    <input type="text" value="{{ $sighting->missingCase->full_name }}" disabled>
                @else
                    <select name="case_id" required>
                        <option value="">Choose a case</option>
                        @foreach ($cases as $case)
                            <option value="{{ $case->id }}" @selected(old('case_id', $selectedCase) == $case->id)>
                                {{ $case->full_name }} ({{ $case->age }}, last seen in {{ $case->area->area_name ?? 'unknown area' }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </label>

            @include('sightings._map-picker', [
                'lat' => old('latitude', $sighting->latitude ?? ''),
                'lng' => old('longitude', $sighting->longitude ?? ''),
            ])

            <label>Place name
                <input type="text" name="location_text" id="location_text" maxlength="255"
                       value="{{ old('location_text', $sighting->location_text ?? '') }}"
                       placeholder="Filled from the pin, or type e.g. Farmgate bus stand">
            </label>

            <label>Area / thana
                <select name="area_id">
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $sighting->area_id ?? '') == $area->id)>{{ $area->area_name }}</option>
                    @endforeach
                </select>
            </label>

            <label>When did you see them?
                <input type="datetime-local" name="sighting_time" max="{{ now()->format('Y-m-d\TH:i') }}" required
                       value="{{ old('sighting_time', $sighting ? $sighting->sighting_time->format('Y-m-d\TH:i') : '') }}">
            </label>

            <label>Photo {{ $sighting ? '(leave empty to keep the current one)' : '(optional, JPG, PNG or WEBP, max 4 MB)' }}
                @if ($sighting && $sighting->photo)
                    <img src="{{ $sighting->photoUrl() }}" alt="Current photo" style="max-height: 140px; width: auto; border-radius: 8px;">
                @endif
                <input type="file" name="photo" accept="image/*">
            </label>

            <label>What did you see?
                <textarea name="description" rows="4" minlength="10" required
                          placeholder="Clothes, who they were with, which way they were going...">{{ old('description', $sighting->description ?? '') }}</textarea>
            </label>

            <button class="btn">{{ $sighting ? 'Save changes' : 'Submit sighting' }}</button>
        </form>
    </section>
@endsection
