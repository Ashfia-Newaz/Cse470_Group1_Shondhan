<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\MissingCase;
use App\Models\Sighting;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

// F6: Sighting Reports
// A logged-in user reports seeing a missing person: photo, map pin, time, linked to a case.
class SightingController extends Controller
{
    // Only verified, still-open cases can get sightings
    public const OPEN_CASE_STATUSES = ['active', 'sighting'];

    public function index(Request $request)
    {
        $sightings = Sighting::with(['missingCase', 'reporter', 'area'])
            ->when($request->filled('case'), fn ($q) => $q->where('missing_case_id', $request->case))
            ->when($request->filled('area'), fn ($q) => $q->where('area_id', $request->area))
            ->latest('seen_at')
            ->paginate(10)
            ->withQueryString();

        return view('sightings.index', [
            'sightings' => $sightings,
            'areas'     => Area::orderBy('area_name')->get(),
            'case'      => $request->filled('case') ? MissingCase::find($request->case) : null,
        ]);
    }

    // Can be opened from a case page: /sightings/create?case=5
    public function create(Request $request)
    {
        return view('sightings.create', [
            'cases'        => MissingCase::whereIn('status', self::OPEN_CASE_STATUSES)->orderBy('full_name')->get(),
            'areas'        => Area::orderBy('area_name')->get(),
            'selectedCase' => $request->query('case'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'missing_case_id' => 'required|exists:missing_cases,id',
            'photo'           => 'nullable|' . ImageUploader::RULE,
            'latitude'        => 'required|numeric|between:-90,90',
            'longitude'       => 'required|numeric|between:-180,180',
            'location_text'   => 'nullable|string|max:255',
            'area_id'         => 'nullable|exists:areas,id',
            'seen_at'         => 'required|date|before_or_equal:now',
            'description'     => 'required|string|min:10|max:2000',
        ], [
            'latitude.required'       => 'Please drop a pin on the map where you saw the person.',
            'longitude.required'      => 'Please drop a pin on the map where you saw the person.',
            'seen_at.before_or_equal' => 'The sighting time cannot be in the future.',
        ]);

        $case = MissingCase::findOrFail($data['missing_case_id']);
        if (! in_array($case->status, self::OPEN_CASE_STATUSES, true)) {
            return back()->withInput()
                ->withErrors(['missing_case_id' => 'Sightings can only be reported for active cases.']);
        }

        $data['photo']   = ImageUploader::store($request->file('photo'), 'sightings');
        $data['user_id'] = $request->user()->id;
        $data['status']  = 'pending';

        $sighting = Sighting::create($data);

        // F20 (Member 4) can notify the family here later.

        return redirect()->route('sightings.show', $sighting)
            ->with('success', 'Thank you! Your sighting has been reported.');
    }

    public function show(Sighting $sighting)
    {
        $sighting->load(['missingCase', 'reporter', 'area']);

        return view('sightings.show', compact('sighting'));
    }

    // Only the person who reported it can delete it
    public function destroy(Request $request, Sighting $sighting)
    {
        abort_unless($request->user()->id === $sighting->user_id, 403);

        ImageUploader::delete($sighting->photo);
        $sighting->delete();

        return redirect()->route('sightings.index')->with('success', 'Sighting deleted.');
    }
}
