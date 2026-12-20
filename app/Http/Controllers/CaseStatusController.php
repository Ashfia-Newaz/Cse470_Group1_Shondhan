<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use App\Services\NotificationService;
use Illuminate\Http\Request;

// F3: Case Lifecycle Tracking
class CaseStatusController extends Controller
{
    // The reporter moves their case forward (sighting, found or closed)
    public function update(Request $request, MissingCase $case)
    {
        // Reporter, officials and admins can do this
        abort_unless($case->canBeUpdatedBy($request->user()), 403);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', MissingCase::OWNER_STATUSES),
        ]);

        if (! $case->changeStatus($data['status'], $request->user()->id)) {
            return back()->with('error', 'A '.$case->status.' case cannot be marked '.$data['status'].'.');
        }

        // Send notifications when a case is marked as found or sighting
        if (in_array($data['status'], ['found', 'sighting'], true)) {

            $statusMessage = $data['status'] === 'found'
                ? "The missing person {$case->full_name} has been marked as found."
                : "A new sighting has been reported for {$case->full_name}.";

            NotificationService::broadcast(
                'case_'.$data['status'],
                $statusMessage,
                route('cases.show', $case),
                $request->user()->id
            );
        }

        return back()->with('success', 'Case marked '.$data['status'].'.');
    }
}

