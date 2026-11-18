@extends('layouts.app')

@section('title', 'Create a community')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F14</span>
        <h1>Create a community</h1>
        <p class="subtitle">One group per area helps neighbours find each other quickly.</p>
    </div>

    <section class="card card-narrow">
        <form method="POST" action="{{ route('communities.store') }}" class="form">
            @csrf
            <label>Name
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Mirpur Shondhan Group" required>
            </label>
            <label>Area / thana
                <select name="area_id" required>
                    <option value="">Choose an area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id') == $area->id)>{{ $area->area_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Description
                <textarea name="description" rows="4" placeholder="Who is this group for?">{{ old('description') }}</textarea>
            </label>
            <button class="btn">Create community</button>
        </form>
    </section>
@endsection
