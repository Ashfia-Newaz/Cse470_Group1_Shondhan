<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\MatchSuggestion;
use App\Models\MissingCase;
use App\Models\Sighting;
use App\Services\ImageUploader;
use App\Services\NotificationService;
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
            ->when($request->filled('case'), fn ($q) => $q->where('case_id', $request->case))
            ->when($request->filled('area'), fn ($q) => $q->where('area_id', $request->area))
            ->latest('sighting_time')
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
        return view('sightings.form', [
            'sighting'     => null,
            'cases'        => $this->openCases(),
            'areas'        => Area::orderBy('area_name')->get(),
            'selectedCase' => $request->query('case'),
        ]);
    }

    // Uses Sighting::submitSighting() from the class diagram
    public function store(Request $request)
    {
        $data = $this->validateForm($request);

        $case = MissingCase::findOrFail($data['case_id']);
        if (! in_array($case->status, self::OPEN_CASE_STATUSES, true)) {
            return back()->withInput()
                ->withErrors(['case_id' => 'Sightings can only be reported for active cases.']);
        }

        $data['photo'] = ImageUploader::store($request->file('photo'), 'sightings');
        $sighting = Sighting::submitSighting($data, $request->user()->id);

        // F3: an active case moves to "sighting" and the timeline records it
        $case->markSightingReported($request->user()->id);

        // Notify all users whenever a new sighting is submitted
        NotificationService::broadcast(
            'case_sighting',
            "A new sighting has been reported for {$case->full_name}.",
            route('cases.show', $case),
            $request->user()->id
        );

        // F8: score this sighting for the family to review
        MatchSuggestion::matchSighting($sighting);

        // F20 (Member 4) can notify the family here later.

        return redirect()->route('sightings.show', $sighting)
            ->with('success', 'Thank you! Your sighting has been reported.');
    }

    public function show(Sighting $sighting)
    {
        $sighting->load(['missingCase', 'reporter', 'area']);

        return view('sightings.show', compact('sighting'));
    }

    public function edit(Request $request, Sighting $sighting)
    {
        abort_unless($sighting->canBeEditedBy($request->user()), 403);

        return view('sightings.form', [
            'sighting'     => $sighting,
            'cases'        => $this->openCases(),
            'areas'        => Area::orderBy('area_name')->get(),
            'selectedCase' => $sighting->case_id,
        ]);
    }

    // Uses $sighting->updateSighting() from the class diagram
    public function update(Request $request, Sighting $sighting)
    {
        abort_unless($sighting->canBeEditedBy($request->user()), 403);

        $data = $this->validateForm($request);
        unset($data['case_id']); // the case can't be changed after reporting

        if ($request->hasFile('photo')) {
            ImageUploader::delete($sighting->photo);
            $data['photo'] = ImageUploader::store($request->file('photo'), 'sightings');
        } else {
            unset($data['photo']);
        }

        $sighting->updateSighting($data);
        MatchSuggestion::matchSighting($sighting); // F8: update the score

        return redirect()->route('sightings.show', $sighting)->with('success', 'Sighting updated.');
    }

    // Only the person who reported it can delete it
    public function destroy(Request $request, Sighting $sighting)
    {
        abort_unless($request->user()->id === $sighting->reporter_id, 403);

        ImageUploader::delete($sighting->photo);
        $sighting->delete();

        return redirect()->route('sightings.index')->with('success', 'Sighting deleted.');
    }

    private function openCases()
    {
        return MissingCase::whereIn('status', self::OPEN_CASE_STATUSES)->orderBy('full_name')->get();
    }

    private function validateForm(Request $request): array
    {
        return $request->validate([
            'case_id'       => 'required|exists:missing_cases,id',
            'photo'         => 'nullable|' . ImageUploader::RULE,
            'latitude'      => 'required|numeric|between:-90,90',
            'longitude'     => 'required|numeric|between:-180,180',
            'location_text' => 'nullable|string|max:255',
            'area_id'       => 'nullable|exists:areas,id',
            'sighting_time' => 'required|date|before_or_equal:now',
            'description'   => 'required|string|min:10|max:2000',
        ], [
            'latitude.required'             => 'Please drop a pin on the map where you saw the person.',
            'longitude.required'            => 'Please drop a pin on the map where you saw the person.',
            'sighting_time.before_or_equal' => 'The sighting time cannot be in the future.',
        ]);
    }
}

