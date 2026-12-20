{{--
    F13 follow button. Usage on any page:
    @include('partials.follow-button', ['type' => 'case', 'id' => $case->id])
    type is case, area or user (verified accounts only). Shows nothing to guests.
--}}
@auth
    @php $following = \App\Models\Follow::isFollowing(auth()->user(), $type, $id); @endphp
    <form method="POST" action="{{ $following ? route('follows.destroy') : route('follows.store') }}" class="inline">
        @csrf
        @if ($following) @method('DELETE') @endif
        <input type="hidden" name="target_type" value="{{ $type }}">
        <input type="hidden" name="target_id" value="{{ $id }}">
        <button class="btn btn-small {{ $following ? 'btn-outline' : '' }}">{{ $following ? 'Following' : 'Follow' }}</button>
    </form>
@endauth
