<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use Illuminate\Http\Request;

// F3: Case Lifecycle Tracking
class CaseStatusController extends Controller
{
    // The reporter moves their case forward (sighting, found or closed)
    public function update(Request $request, MissingCase $case)
    {
        // For now only the reporter can do this. Officials and admins come with S2 roles.
        abort_unless($case->isReporter($request->user()), 403);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', MissingCase::OWNER_STATUSES),
        ]);

        if (! $case->changeStatus($data['status'], $request->user()->id)) {
            return back()->with('error', 'A '.$case->status.' case cannot be marked '.$data['status'].'.');
        }

        return back()->with('success', 'Case marked '.$data['status'].'.');
    }
}
