@extends('layouts.app')

@section('title', 'New community')

@section('content')
    <div class="card narrow">
        <h1>Create a community</h1>
        <form method="POST" action="{{ route('communities.store') }}" class="form">
            @csrf
            <label>Name
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Mirpur Neighbours" required>
            </label>
            <label>Area
                <select name="area" required>
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area }}" @selected(old('area') === $area)>{{ $area }}</option>
                    @endforeach
                </select>
            </label>
            <label>Description
                <textarea name="description" rows="4">{{ old('description') }}</textarea>
            </label>
            <button class="btn">Create</button>
        </form>
    </div>
@endsection
