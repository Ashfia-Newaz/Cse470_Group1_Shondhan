<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\MissingCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// F12: Area Feed with Search and Filters
class FeedController extends Controller
{
    // What the status filter offers. "open" = still missing (active or sighting reported).
    public const STATUS_FILTERS = [
        'open' => ['active', 'sighting'],
        'active' => ['active'],
        'sighting' => ['sighting'],
        'found' => ['found'],
        'closed' => ['closed'],
        'all' => ['active', 'sighting', 'found', 'closed'], // never pending or rejected
    ];

    public function index(Request $request)
    {
        $areaId = $this->chosenArea($request);
        $status = array_key_exists($request->query('status'), self::STATUS_FILTERS) ? $request->query('status') : 'open';
        $minAge = $request->filled('min_age') ? $request->integer('min_age') : null;
        $maxAge = $request->filled('max_age') ? $request->integer('max_age') : null;
        $search = trim((string) $request->query('q', ''));

        $cases = MissingCase::query()
            ->with('area')
            ->whereIn('status', self::STATUS_FILTERS[$status])
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->when($minAge !== null, fn ($q) => $q->where('age', '>=', $minAge))
            ->when($maxAge !== null, fn ($q) => $q->where('age', '<=', $maxAge))
            ->when($search !== '', fn ($q) => $q->where('full_name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('feed.index', [
            'cases' => $cases,
            'areas' => Area::orderBy('area_name')->get(),
            'areaId' => $areaId,
            'status' => $status,
            'minAge' => $minAge,
            'maxAge' => $maxAge,
            'search' => $search,
        ]);
    }

    // The area the user picked. On the first visit (no ?area= in the link) a logged-in
    // user gets their own area: the area of the first community they joined (F14).
    private function chosenArea(Request $request): ?int
    {
        if ($request->has('area')) {
            return $request->integer('area') ?: null; // empty = all areas
        }

        $user = $request->user();
        if (! $user) {
            return null;
        }

        return DB::table('community_members')
            ->join('communities', 'communities.id', '=', 'community_members.community_id')
            ->where('community_members.user_id', $user->id)
            ->orderBy('community_members.created_at')
            ->value('communities.area_id');
    }
}
