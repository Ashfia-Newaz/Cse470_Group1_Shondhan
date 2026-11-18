{{-- F14: "Area communities" sidebar, shared by the communities pages --}}
<section class="card">
    <div class="card-head">
        <h2 class="side-title">Area communities</h2>
        @auth
            <a href="{{ route('communities.create') }}" class="strong-link">+ Create</a>
        @endauth
    </div>

    <form method="GET" action="{{ route('communities.index') }}" class="inline-form">
        <label class="grow">
            <span class="sr-only">Search communities</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by area">
        </label>
    </form>

    @forelse ($allCommunities as $c)
        <div class="item item-row">
            <div>
                <a href="{{ route('communities.show', $c) }}" class="item-title">{{ $c->name }}</a>
                <div class="muted">{{ $c->area->area_name }} · {{ number_format($c->members_count) }} {{ \Illuminate\Support\Str::plural('member', $c->members_count) }}</div>
            </div>
            @auth
                @if (in_array($c->id, $joinedIds))
                    <form method="POST" action="{{ route('communities.leave', $c) }}" class="inline">
                        @csrf
                        <button class="btn btn-outline" title="Click to leave">Joined</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('communities.join', $c) }}" class="inline">
                        @csrf
                        <button class="btn">Join</button>
                    </form>
                @endif
            @endauth
        </div>
    @empty
        <p class="empty">No communities match "{{ request('q') }}".</p>
    @endforelse

    @guest
        <p class="empty"><a href="{{ route('login') }}">Log in</a> to join a community.</p>
    @endguest
</section>
