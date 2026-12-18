{{-- F8: one match suggestion. Needs $match. --}}
@php
    $person = $match->foundPerson;
    $sighting = $match->sighting;
    $photo = $person ? $person->photoUrl() : $sighting?->photoUrl();
@endphp

<div class="item">
    <div class="item-row" style="align-items: flex-start; justify-content: flex-start;">
        @if ($photo)
            <img src="{{ $photo }}" alt="Photo" style="width: 90px; height: 90px; object-fit: cover; border-radius: 8px;">
        @endif
        <div class="stack" style="flex: 1;">
            <div class="badges">
                <span class="badge">{{ $person ? 'Found person' : 'Sighting' }}</span>
                <span class="badge {{ $match->status === 'confirmed' ? 'badge-completed' : ($match->status === 'rejected' ? 'badge-urgent' : 'badge-ongoing') }}">{{ ucfirst($match->status) }}</span>
            </div>

            <div class="item-title">
                {{ $match->missingCase->full_name }}
                ↔
                @if ($person)
                    <a href="{{ route('found-persons.show', $person) }}">Found at {{ $person->found_location }}</a>
                @else
                    <a href="{{ route('sightings.show', $sighting) }}">Seen {{ $sighting->sighting_time->format('d M Y') }}</a>
                @endif
            </div>

            <div class="progress" title="Match score"><span style="width: {{ (int) $match->match_score }}%;"></span></div>
            <div class="muted"><strong>{{ (int) $match->match_score }}/100</strong> match score</div>

            <ul class="muted" style="margin: 6px 0 0 18px;">
                @foreach ($match->matching_factors as $factor)
                    <li>{{ $factor }}</li>
                @endforeach
            </ul>

            {{-- F9: Match Review and Confirmation --}}
            @if ($match->status === 'pending' && $match->missingCase->canBeUpdatedBy(auth()->user()))
                <form method="POST" class="form" style="margin-top: 10px;">
                    @csrf
                    <label>Remarks (optional)
                        <input type="text" name="remarks" maxlength="500" placeholder="e.g. Confirmed by phone with the shelter">
                    </label>
                    <div style="display: flex; gap: 8px;">
                        <button class="btn btn-small" formaction="{{ route('matches.confirm', $match) }}"
                                onclick="return confirm('{{ $person ? 'Confirm this is the missing person? The case will be marked found.' : 'Confirm this sighting?' }}')">
                            {{ $person ? 'Confirm match' : 'Confirm sighting' }}
                        </button>
                        <button class="btn btn-danger btn-small" formaction="{{ route('matches.reject', $match) }}">Reject</button>
                    </div>
                </form>
            @elseif ($review = $match->reviews->first())
                <p class="muted" style="margin-top: 8px;">
                    {{ ucfirst($review->decision) }} by {{ $review->reviewer->name ?? 'a user' }}
                    on {{ $review->created_at->format('d M Y') }}@if ($review->remarks): "{{ $review->remarks }}"@endif
                </p>
            @endif
        </div>
    </div>
</div>
