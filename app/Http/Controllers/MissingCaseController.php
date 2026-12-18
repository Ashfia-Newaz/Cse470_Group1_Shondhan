<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\CaseStatusHistory;
use App\Models\MissingCase;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class MissingCaseController extends Controller
{
    public function index()
    {
        $cases = MissingCase::where('status', '!=', 'pending')->where('status', '!=', 'rejected')->with('area')->latest()->get();
        return view('cases.index', compact('cases'));
    }

    public function create()
    {
        return view('cases.create', ['areas' => Area::orderBy('area_name')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateForm($request);

        // F1: save the photo with the shared S4 uploader
        $validated['photo'] = ImageUploader::store($request->file('photo'), 'cases');

        $validated['reporter_id'] = $request->user()->id;
        $case = MissingCase::create($validated);

        // F3: first timeline entry (new case starts as pending)
        CaseStatusHistory::recordChange($case, null, 'pending', $request->user()->id);

        return redirect()->route('cases.show', $case)
            ->with('success', 'Case reported. It will be visible after verification.');
    }

    public function show(Request $request, MissingCase $case)
    {
        // Pending and rejected cases are private (reporter, officials and admins only)
        abort_unless($case->canBeViewedBy($request->user()), 403);

        $case->load('statusHistories.changer', 'area');
        return view('cases.show', compact('case'));
    }

    // F1: open the edit form (only the reporter)
    public function edit(Request $request, MissingCase $case)
    {
        abort_unless($case->canBeEditedBy($request->user()), 403);

        return view('cases.edit', [
            'case'  => $case,
            'areas' => Area::orderBy('area_name')->get(),
        ]);
    }

    // F1: save the edited case
    public function update(Request $request, MissingCase $case)
    {
        abort_unless($case->canBeEditedBy($request->user()), 403);

        $validated = $this->validateForm($request);

        if ($request->hasFile('photo')) {
            // A new photo replaces the old one
            ImageUploader::delete($case->photo);
            $validated['photo'] = ImageUploader::store($request->file('photo'), 'cases');
        } else {
            // No new photo chosen, so keep the old one
            unset($validated['photo']);
        }

        $case->updateCase($validated);

        return redirect()->route('cases.show', $case)->with('success', 'Case updated.');
    }

    // F1: delete a case with its photos, comments and tips
    public function destroy(Request $request, MissingCase $case)
    {
        abort_unless($case->canBeDeletedBy($request->user()), 403);

        $case->deleteCase();

        return redirect()->route('cases.index')->with('success', 'Case deleted.');
    }

    // Same rules for reporting and editing
    private function validateForm(Request $request): array
    {
        return $request->validate([
            'full_name'          => 'required|string|max:255',
            'age'                => 'required|integer|min:0|max:120',
            'gender'             => 'required|in:male,female,other',
            'description'        => 'nullable|string',
            'identifying_marks'  => 'nullable|string',
            'area_id'            => 'required|exists:areas,id',
            'last_seen_location' => 'nullable|string|max:255',
            'last_seen_at'       => 'required|date|before_or_equal:now',
            'gd_number'          => 'nullable|string|max:100',
            'photo'              => 'nullable|'.ImageUploader::RULE,
        ]);
    }
}
