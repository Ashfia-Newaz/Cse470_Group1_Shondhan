{{-- F17. Usage on Member 1's case page: @include('partials.case-feedback', ['caseId' => $case->id]) --}}
@php
    $viewer = auth()->user();
    $comments = \App\Models\CaseComment::with(['author', 'replies.author'])
        ->where('case_id', $caseId)->whereNull('parent_id')->latest()->get();
    $canViewTips = \App\Support\CaseAccess::canViewTips($viewer, $caseId);
@endphp

<section style="margin-top:1.5rem;">
    <h2>Comments ({{ $comments->count() + $comments->sum(fn ($c) => $c->replies->count()) }})</h2>

    @auth
        <form method="POST" action="{{ route('feedback.comments.store', $caseId) }}" style="margin-bottom:1rem;">
            @csrf
            <textarea name="body" rows="3" placeholder="Write a helpful comment..." required style="width:100%;"></textarea>
            <label><input type="checkbox" name="anonymous" value="1"> Post anonymously</label>
            <button class="btn btn-small">Post comment</button>
        </form>
    @else
        <p><a href="{{ route('login') }}">Log in</a> to comment. You can still send an anonymous tip below.</p>
    @endauth

    @forelse ($comments as $c)
        @include('partials.comment-item', ['c' => $c, 'nested' => false])
    @empty
        <p style="color:#777;">No comments yet.</p>
    @endforelse
</section>

<section style="margin-top:2rem;padding:1rem;border:1px dashed #999;border-radius:8px;">
    <h2>Send a private tip</h2>
    <p style="color:#555;">Saw something? Tips are not public. Only the case owner, verified officials and admins can read them.</p>
    <form method="POST" action="{{ route('feedback.tips.store', $caseId) }}">
        @csrf
        <textarea name="body" rows="4" placeholder="What did you see or know? (min 10 characters)" required style="width:100%;margin-bottom:.5rem;">{{ old('body') }}</textarea>
        <input type="text" name="location" placeholder="Where? (optional)" value="{{ old('location') }}" style="width:100%;margin-bottom:.5rem;">
        <input type="text" name="contact" placeholder="Contact for follow-up (optional)" value="{{ old('contact') }}" style="width:100%;margin-bottom:.5rem;">
        @auth
            <label><input type="checkbox" name="anonymous" value="1" checked> Hide my name</label>
        @else
            <small style="color:#777;">You are not logged in, so this tip is fully anonymous.</small>
        @endauth
        <div><button class="btn btn-small">Send tip</button></div>
    </form>

    @if ($canViewTips)
        <p style="margin-top:.8rem;"><a href="{{ route('feedback.tips.index', $caseId) }}">View received tips &rarr;</a></p>
    @endif
</section>
