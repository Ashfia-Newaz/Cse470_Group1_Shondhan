<div style="margin:.6rem 0 .6rem {{ ($nested ?? false) ? '2rem' : '0' }};padding:.7rem .9rem;border:1px solid #ddd;border-radius:8px;">
    <strong>{{ $c->displayName($viewer) }}</strong>
    @unless ($c->is_anonymous) @include('partials.verified-badge', ['user' => $c->author]) @endunless
    <small style="color:#777;"> &middot; {{ $c->created_at->diffForHumans() }}</small>
    <p style="margin:.4rem 0;white-space:pre-line;">{{ $c->body }}</p>

    @auth
        <details>
            <summary style="cursor:pointer;color:#1d6fdc;">Reply</summary>
            <form method="POST" action="{{ route('feedback.comments.store', $caseId) }}">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $c->id }}">
                <textarea name="body" rows="2" required style="width:100%;margin:.4rem 0;"></textarea>
                <label><input type="checkbox" name="anonymous" value="1"> Post anonymously</label>
                <button class="btn btn-small">Reply</button>
            </form>
        </details>
        @if ($c->canBeDeletedBy($viewer))
            <form method="POST" action="{{ route('feedback.comments.destroy', $c) }}" onsubmit="return confirm('Delete this comment?')">
                @csrf @method('DELETE')
                <button class="link-button">Delete</button>
            </form>
        @endif
    @endauth

    @foreach ($c->replies ?? [] as $reply)
        @include('partials.comment-item', ['c' => $reply, 'nested' => true])
    @endforeach
</div>
