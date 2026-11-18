<?php

namespace App\Http\Controllers;

use App\Models\CaseStatusHistory;
use App\Models\MissingCase;
use Illuminate\Http\Request;

class MissingCaseController extends Controller
{
    public function index()
    {
        $cases = MissingCase::where('status', '!=', 'pending')->where('status', '!=', 'rejected')->latest()->get();
        return view('cases.index', compact('cases'));
    }

    public function create()
    {
        return view('cases.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name'          => 'required|string|max:255',
            'age'                => 'required|integer|min:0|max:120',
            'gender'             => 'required|in:male,female,other',
            'description'        => 'nullable|string',
            'identifying_marks'  => 'nullable|string',
            'last_seen_area'     => 'required|string|max:255',
            'last_seen_location' => 'nullable|string|max:255',
            'last_seen_at'       => 'required|date|before_or_equal:now',
            'gd_number'          => 'nullable|string|max:100',
        ]);

        $validated['reporter_id'] = $request->user()->id;
        $case = MissingCase::create($validated);

        // F3: first timeline entry (new case starts as pending)
        CaseStatusHistory::recordChange($case, null, 'pending', $request->user()->id);

        return redirect()->route('cases.show', $case)
            ->with('success', 'Case reported. It will be visible after verification.');
    }

    public function show(MissingCase $case)
    {
        $case->load('statusHistories.changer');
        return view('cases.show', compact('case'));
    }
}