<?php

namespace App\Http\Controllers;

use App\Models\MatchReview;
use App\Models\MatchSuggestion;
use Illuminate\Http\Request;

// F9: Match Review and Confirmation
// The family (case reporter), officials and admins confirm or reject a suggested match.
class MatchReviewController extends Controller
{
    // Uses MatchReview::confirmMatch() from the class diagram
    public function confirm(Request $request, MatchSuggestion $match)
    {
        $remarks = $this->check($request, $match);

        MatchReview::confirmMatch($match, $request->user(), $remarks);

        return back()->with('success', $match->found_person_id
            ? 'Match confirmed. The case is now marked as found.'
            : 'Sighting confirmed. Thank you for reviewing it.');
    }

    // Uses MatchReview::rejectMatch() from the class diagram
    public function reject(Request $request, MatchSuggestion $match)
    {
        $remarks = $this->check($request, $match);

        MatchReview::rejectMatch($match, $request->user(), $remarks);

        return back()->with('success', 'Match rejected.');
    }

    // Only the family, officials and admins, and only once per match
    private function check(Request $request, MatchSuggestion $match): ?string
    {
        abort_unless($match->missingCase->canBeUpdatedBy($request->user()), 403);

        $data = $request->validate(['remarks' => 'nullable|string|max:500']);

        if ($match->status !== 'pending') {
            abort(back()->with('error', 'This match was already '.$match->status.'.'));
        }

        return $data['remarks'] ?? null;
    }
}
