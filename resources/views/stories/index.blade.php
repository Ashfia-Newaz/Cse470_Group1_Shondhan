@extends('layouts.app')

@section('title', 'Reunion Stories')

@section('content')
    <div class="page-head">
        <h1>Reunion stories</h1>
        <p class="subtitle">Families who found their loved ones again.</p>
    </div>

    @if ($stories->isEmpty())
        <div class="card muted">No stories yet. Families can share one after their loved one is found.</div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 18px;">
            @foreach ($stories as $story)
                @include('stories._card', ['story' => $story])
            @endforeach
        </div>
        {{ $stories->links('pagination::simple-default') }}
    @endif
@endsection
