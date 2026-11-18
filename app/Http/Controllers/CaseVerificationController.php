<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use Illuminate\Http\Request;

class CaseVerificationController extends Controller
{
    public function index()
    {
        $cases = MissingCase::where('status', 'pending')->oldest()->get();
        return view('verify.index', compact('cases'));
    }

    public function approve(MissingCase $case)
    {
        if ($case->status !== 'pending') {
            return back()->with('error', 'Only pending cases can be approved.');
        }

        $case->update([
            'status' => 'active',
            'verified_at' => now(),
        ]);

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

        $case->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'verified_at' => now(),
        ]);

        return back()->with('success', "Case of {$case->full_name} rejected.");
    }
}