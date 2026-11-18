@extends('layouts.app')

@section('title', 'Found persons')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 2 · F7</span>
        <h1>Found persons</h1>
        <p class="subtitle">People who were found but cannot say who they are. Do you recognise anyone?</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>{{ $status === 'open' ? 'Still looking for family' : ucfirst($status) . ' posts' }}</h2>
                    <span class="tag">{{ $posts->total() }} {{ \Illuminate\Support\Str::plural('post', $posts->total()) }}</span>
                </div>

                @forelse ($posts as $post)
                    <div class="item">
                        <div class="item-row" style="align-items: flex-start; justify-content: flex-start;">
                            <img src="{{ $post->photoUrl() }}" alt="Found person photo"
                                 style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                            <div class="stack">
                                <div class="badges">
                                    <span class="badge">{{ ucfirst($post->gender) }}</span>
                                    <span class="badge">{{ $post->ageLabel() }}</span>
                                    @if ($post->area)
                                        <span class="badge">{{ $post->area->area_name }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('found-persons.show', $post) }}" class="item-title">Found at {{ $post->found_location }}</a>
                                <div class="muted">Found {{ $post->found_at->format('d M Y') }} ({{ $post->found_at->diffForHumans() }})</div>
                                <p>{{ \Illuminate\Support\Str::limit($post->description, 140) }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="empty">No found person posts match these filters.</p>
                @endforelse

                {{ $posts->links('pagination::simple-default') }}
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Found someone?</h2>
                <p class="muted" style="margin: 4px 0 14px;">Post their photo and details so their family can find them.</p>
                @auth
                    <a href="{{ route('found-persons.create') }}" class="btn btn-block">+ Post a found person</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-block">Log in to post</a>
                @endauth
            </section>

            <section class="card">
                <h2 class="side-title">Filter</h2>
                <form method="GET" class="form">
                    <label>Area / thana
                        <select name="area">
                            <option value="">All areas</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected(request('area') == $area->id)>{{ $area->area_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Gender
                        <select name="gender">
                            <option value="">Any</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender }}" @selected(request('gender') === $gender)>{{ ucfirst($gender) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Status
                        <select name="status">
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">Apply</button>
                </form>
            </section>
        </aside>
    </div>
@endsection
