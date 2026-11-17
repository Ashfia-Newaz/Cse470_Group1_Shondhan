<?php

namespace App\Http\Controllers;

use App\Models\SearchDrive;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// F15: Search Drive Management — drives and volunteers
class SearchDriveController extends Controller
{
    public function index(Request $request)
    {
        $drives = SearchDrive::query()
            ->filter($request->query('area'), $request->query('status'))
            ->with('organizer')
            ->withCount(['volunteers', 'zones'])
            ->withCount(['zones as covered_zones_count' => fn ($q) => $q->where('is_covered', true)])
            ->orderBy('drive_date')
            ->paginate(12)
            ->withQueryString();

        return view('drives.index', [
            'drives' => $drives,
            'areas' => config('areas'),
            'statuses' => SearchDrive::STATUSES,
        ]);
    }

    public function create()
    {
        return view('drives.create', ['areas' => config('areas')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'area' => ['required', Rule::in(config('areas'))],
            'drive_date' => 'required|date|after_or_equal:today',
            'meeting_point' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'zones' => 'required|string', // one zone name per line
        ]);

        // Turn the textarea into a clean list of zone names
        $zoneNames = collect(preg_split('/\r\n|\r|\n/', $data['zones']))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique()
            ->values();

        if ($zoneNames->isEmpty()) {
            return back()->withErrors(['zones' => 'Add at least one zone.'])->withInput();
        }

        unset($data['zones']);
        $drive = SearchDrive::create($data + ['organizer_id' => $request->user()->id]);

        foreach ($zoneNames as $name) {
            $drive->zones()->create(['name' => $name]);
        }

        return redirect()->route('drives.show', $drive)->with('success', 'Search drive created.');
    }

    public function show(Request $request, SearchDrive $drive)
    {
        $drive->load(['organizer', 'volunteers', 'zones.assignee']);

        return view('drives.show', [
            'drive' => $drive,
            'progress' => $drive->progressPercent(),
            'isOrganizer' => $drive->isOrganizer($request->user()),
            'isVolunteer' => $drive->hasVolunteer($request->user()),
        ]);
    }

    public function volunteer(Request $request, SearchDrive $drive)
    {
        if ($drive->status === 'completed') {
            return back()->with('error', 'This drive is already completed.');
        }

        $drive->volunteers()->syncWithoutDetaching([$request->user()->id]);

        return back()->with('success', 'Thanks for volunteering!');
    }

    public function withdraw(Request $request, SearchDrive $drive)
    {
        $userId = $request->user()->id;

        $drive->volunteers()->detach($userId);
        // Free the zones this volunteer was holding so the organizer can reassign them
        $drive->zones()->where('assigned_to', $userId)->update(['assigned_to' => null]);

        return back()->with('success', 'You withdrew from this drive.');
    }

    public function destroy(Request $request, SearchDrive $drive)
    {
        abort_unless($drive->isOrganizer($request->user()), 403);

        $drive->delete();

        return redirect()->route('drives.index')->with('success', 'Search drive deleted.');
    }
}
