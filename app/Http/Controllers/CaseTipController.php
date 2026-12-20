<?php

namespace App\Http\Controllers;

use App\Models\CaseTip;
use App\Models\MissingCase;
use App\Models\User;
use App\Support\CaseAccess;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// F17: Anonymous Tips (private, guests may send, throttled in the route)
class CaseTipController extends Controller
{
    public function store(Request $request, int $caseId)
    {
        abort_unless(CaseAccess::exists($caseId), 404);

        if (CaseAccess::isOwner($request->user(), $caseId)) {
            return back()->with('error', 'You cannot submit a tip on your own case.');
        }

        $data = $request->validate([
            'body' => 'required|string|min:10|max:3000',
            'location' => 'nullable|string|max:255',
            'contact' => 'nullable|string|max:255',
        ]);

        $user = $request->user();

        CaseTip::create($data + [
            'case_id' => $caseId,
            'user_id' => $user?->id,
            'is_anonymous' => ! $user || $request->boolean('anonymous'),
        ]);

        // Get the owner of the missing-person case
        $case = MissingCase::findOrFail($caseId);

        // Notify the case owner
        $recipientIds = collect([$case->reporter_id]);

        // Notify admins and verified officials
        $officialAndAdminIds = User::where('role', 'admin')
            ->orWhere(function ($query) {
                $query->where('role', 'official')
                    ->where('is_verified', true);
            })
            ->pluck('id');

        $recipientIds = $recipientIds
            ->merge($officialAndAdminIds)
            ->unique()
            ->filter(function ($recipientId) use ($user) {
                // Do not notify the person who submitted the tip
                return $user === null || (int) $recipientId !== (int) $user->id;
            });

        // Send private notifications only to permitted recipients
        foreach ($recipientIds as $recipientId) {
            NotificationService::sendToUser(
                $recipientId,
                'case_tip',
                'A new tip has been submitted for a missing-person case.',
                route('cases.show', $caseId)
            );
        }

        return back()->with('success', 'Thank you. Your tip was sent privately to the case team.');
    }

    public function index(Request $request, int $caseId)
    {
        abort_unless(CaseAccess::canViewTips($request->user(), $caseId), 403);

        return view('tips.index', [
            'caseId' => $caseId,
            'tips' => CaseTip::with('sender')->where('case_id', $caseId)->latest()->get(),
            'statuses' => CaseTip::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, CaseTip $tip)
    {
        abort_unless(CaseAccess::canViewTips($request->user(), $tip->case_id), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(CaseTip::STATUSES)]
        ]);

        $tip->update($data);

        return back()->with('success', 'Tip marked '.$data['status'].'.');
    }
}

