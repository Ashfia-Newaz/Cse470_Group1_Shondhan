@extends('layouts.app')

@section('title', 'New search drive')

@section('content')
    <div class="card narrow">
        <h1>Plan a search drive</h1>
        <form method="POST" action="{{ route('drives.store') }}" class="form">
            @csrf
            <label>Title
                <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Search for Rafi, Mirpur 10" required>
            </label>
            <label>Area
                <select name="area" required>
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area }}" @selected(old('area') === $area)>{{ $area }}</option>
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
                <textarea name="description" rows="3">{{ old('description') }}</textarea>
            </label>
            <label>Zones (one per line)
                <textarea name="zones" rows="5" placeholder="Block A&#10;Block B&#10;Bus stand area" required>{{ old('zones') }}</textarea>
            </label>
            <button class="btn">Create drive</button>
        </form>
    </div>
@endsection
