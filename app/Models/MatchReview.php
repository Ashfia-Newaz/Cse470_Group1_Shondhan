<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F9: Match Review and Confirmation (class diagram: MatchReview)
// The family, an official or an admin confirms or rejects a match suggestion from F8.
class MatchReview extends Model
{
    protected $fillable = ['match_id', 'reviewer_id', 'decision', 'remarks'];

    // Class diagram: MatchSuggestion 1 -- reviewed through -- 0..* MatchReview
    public function matchSuggestion(): BelongsTo
    {
        return $this->belongsTo(MatchSuggestion::class, 'match_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    // Class diagram method: +confirmMatch()
    public static function confirmMatch(MatchSuggestion $match, User $reviewer, ?string $remarks = null): self
    {
        $review = self::record($match, $reviewer, 'confirmed', $remarks);
        $case = $match->missingCase;

        if ($match->sighting) {
            // A confirmed sighting (F10 gives the reporter helper points for this)
            $match->sighting->update(['status' => 'confirmed']);
            HelperPointTransaction::forConfirmedSighting($match->sighting);
        }

        if ($match->foundPerson) {
            // The person is found: mark the post matched and move the case to "found" (F3 timeline)
            $match->foundPerson->update(['status' => 'matched']);
            $case->changeStatus('found', $reviewer->id);

            // Other suggestions for this case or this person can no longer be right
            MatchSuggestion::where('status', 'pending')
                ->whereNotNull('found_person_id')
                ->where('id', '!=', $match->id)
                ->where(fn ($q) => $q->where('case_id', $case->id)->orWhere('found_person_id', $match->found_person_id))
                ->update(['status' => 'rejected']);
        }

        return $review;
    }

    // Class diagram method: +rejectMatch()
    public static function rejectMatch(MatchSuggestion $match, User $reviewer, ?string $remarks = null): self
    {
        $review = self::record($match, $reviewer, 'rejected', $remarks);

        if ($match->sighting) {
            $match->sighting->update(['status' => 'rejected']);
        }

        return $review;
    }

    private static function record(MatchSuggestion $match, User $reviewer, string $decision, ?string $remarks): self
    {
        $match->update(['status' => $decision]);

        return self::create([
            'match_id'    => $match->id,
            'reviewer_id' => $reviewer->id,
            'decision'    => $decision,
            'remarks'     => $remarks,
        ]);
    }
}
