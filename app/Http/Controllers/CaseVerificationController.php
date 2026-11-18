<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use Illuminate\Http\Request;

class CaseVerificationController extends Controller
{
    public function index()
    {
        $cases = MissingCase::where('status', 'pending')->with('area')->oldest()->get();
        return view('verify.index', compact('cases'));
    }

    public function approve(Request $request, MissingCase $case)
    {
        if ($case->status !== 'pending') {
            return back()->with('error', 'Only pending cases can be approved.');
        }

        // F3: approveCase() also saves the change in the timeline
        $case->approveCase($request->user()?->id);

        return back()->with('success', "Case of {$case->full_name} approved.");
    }

    public function reject(Request $request, MissingCase $case)
    {
        if ($case->status !== 'pending') {
            return back()->with('error', 'Only pending cases can be rejected.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $case->rejectCase($request->user()?->id, $request->rejection_reason);

        return back()->with('success', "Case of {$case->full_name} rejected.");
    }
}