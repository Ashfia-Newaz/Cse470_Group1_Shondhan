<?php

namespace App\Http\Controllers;

use App\Models\MatchSuggestion;
use App\Models\MissingCase;
use Illuminate\Http\Request;

// F8: Smart Match Suggestions
// Shows likely matches between missing cases and found persons or sightings.
// Only the family (case reporter), officials and admins can see them.
class MatchSuggestionController extends Controller
{
    public const STATUSES = ['pending', 'confirmed', 'rejected'];

    // "My matches": matches for the cases I reported. Officials and admins see all cases.
    public function index(Request $request)
    {
        $user = $request->user();
        $status = in_array($request->status, self::STATUSES, true) ? $request->status : 'pending';

        $cases = MissingCase::whereIn('status', MatchSuggestion::OPEN_CASE_STATUSES)
            ->when(! $user->isOfficial() && ! $user->isAdmin(), fn ($q) => $q->where('reporter_id', $user->id))
            ->get();

        // Refresh scores, so cases approved after a found person was posted also get matches
        $cases->each(fn (MissingCase $case) => MatchSuggestion::matchCase($case));

        $matches = MatchSuggestion::with(['missingCase.area', 'foundPerson.area', 'sighting.area', 'reviews.reviewer'])
            ->where('status', $status)
            ->when(! $user->isOfficial() && ! $user->isAdmin(),
                fn ($q) => $q->whereHas('missingCase', fn ($c) => $c->where('reporter_id', $user->id)))
            ->orderByDesc('match_score')
            ->paginate(10)
            ->withQueryString();

        return view('matches.index', [
            'matches'  => $matches,
            'status'   => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    // All matches for one case
    public function forCase(Request $request, MissingCase $case)
    {
        abort_unless($case->canBeUpdatedBy($request->user()), 403);

        MatchSuggestion::matchCase($case);

        $matches = MatchSuggestion::with(['foundPerson.area', 'sighting.area', 'reviews.reviewer'])
            ->where('case_id', $case->id)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END")
            ->orderByDesc('match_score')
            ->get();

        return view('matches.case', compact('case', 'matches'));
    }
}
