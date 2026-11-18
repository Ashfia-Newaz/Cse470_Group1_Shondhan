{{-- Usage: @include('partials.verified-badge', ['user' => $someUser]) --}}
@if ($user && $user->is_verified)
    <span title="Verified official" style="display:inline-block;background:#1d6fdc;color:#fff;font-size:.72rem;font-weight:600;padding:1px 8px;border-radius:999px;vertical-align:middle;">&#10003; Verified Official</span>
@endif
