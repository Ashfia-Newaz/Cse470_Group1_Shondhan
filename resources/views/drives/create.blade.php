@extends('layouts.app')

@section('title', 'Plan a search drive')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F15</span>
        <h1>Plan a search drive</h1>
        <p class="subtitle">List the zones to search. You can assign volunteers once they sign up.</p>
    </div>

    <section class="card card-narrow">
        <form method="POST" action="{{ route('drives.store') }}" class="form">
            @csrf
            <label>Title
                <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Search for Rafi, Mirpur 10" required>
            </label>
            <label>Area / thana
                <select name="area_id" required>
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', request('area')) == $area->id)>{{ $area->area_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Date
                <input type="date" name="drive_date" value="{{ old('drive_date') }}" min="{{ now()->toDateString() }}" required>
            </label>
            <label>Meeting point
                <input type="text" name="meeting_point" value="{{ old('meeting_point') }}" placeholder="e.g. Mirpur 10 roundabout">
            </label>
            <label>Description
                <textarea name="description" rows="3" placeholder="Who are we looking for? Any details volunteers should know?">{{ old('description') }}</textarea>
            </label>
            <label>Zones (one per line)
                <textarea name="zones" rows="5" placeholder="Kazipara&#10;Metro station area&#10;Bus stand" required>{{ old('zones') }}</textarea>
            </label>
            <button class="btn">Create drive</button>
        </form>
    </section>
@endsection
