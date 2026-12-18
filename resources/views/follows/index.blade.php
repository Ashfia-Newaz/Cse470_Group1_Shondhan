@extends('layouts.app')

@section('title', 'Following')

@section('content')
    <div class="page-head">
        <span class="eyebrow">Member 3 · F13</span>
        <h1>Following</h1>
        <p class="subtitle">Cases, areas and verified accounts you follow.</p>
    </div>

    <div class="layout">
        <div class="layout-main">
            <section class="card">
                <div class="card-head">
                    <h2>Cases</h2>
                    <span class="tag">{{ $cases->count() }}</span>
                </div>
                @forelse ($cases as $case)
                    <div class="item item-row">
                        <div>
                            <a href="{{ route('cases.show', $case) }}" class="item-title">{{ $case->full_name }}</a>
                            <div class="muted">{{ ucfirst($case->status) }} · {{ $case->area->area_name ?? 'Unknown area' }}</div>
                        </div>
                        @include('partials.follow-button', ['type' => 'case', 'id' => $case->id])
                    </div>
                @empty
                    <p class="empty">You don't follow any cases yet. Use Follow on the <a href="{{ route('feed.index') }}">Area Feed</a>.</p>
                @endforelse
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Areas</h2>
                    <span class="tag">{{ $areas->count() }}</span>
                </div>
                @forelse ($areas as $area)
                    <div class="item item-row">
                        <div>
                            <a href="{{ route('feed.index', ['area' => $area->id]) }}" class="item-title">{{ $area->area_name }}</a>
                            <div class="muted">{{ $area->district }}</div>
                        </div>
                        @include('partials.follow-button', ['type' => 'area', 'id' => $area->id])
                    </div>
                @empty
                    <p class="empty">You don't follow any areas yet. Pick an area on the <a href="{{ route('feed.index') }}">Area Feed</a> and press Follow.</p>
                @endforelse
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Verified accounts</h2>
                    <span class="tag">{{ $accounts->count() }}</span>
                </div>
                @forelse ($accounts as $account)
                    <div class="item item-row">
                        <div class="item-title">{{ $account->name }} @include('partials.verified-badge', ['user' => $account])</div>
                        @include('partials.follow-button', ['type' => 'user', 'id' => $account->id])
                    </div>
                @empty
                    <p class="empty">You don't follow any verified accounts yet.</p>
                @endforelse
            </section>
        </div>

        <aside class="layout-side">
            <section class="card">
                <h2 class="side-title">Verified accounts to follow</h2>
                @forelse ($verifiedAccounts as $account)
                    <div class="item item-row">
                        <div class="item-title">{{ $account->name }} @include('partials.verified-badge', ['user' => $account])</div>
                        @include('partials.follow-button', ['type' => 'user', 'id' => $account->id])
                    </div>
                @empty
                    <p class="empty">No other verified accounts yet.</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection
