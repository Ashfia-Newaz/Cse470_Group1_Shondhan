<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserReport;
use App\Models\UserBlock;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Display report form, report history, and blocked users
    public function index()
    {
        // Only normal users can access the Report / Block page
        abort_unless(auth()->user()->role !== 'admin', 403);

        $users = User::where('id', '!=', auth()->id())
            ->orderBy('name')
            ->get();

        $reports = UserReport::where('reporter_id', auth()->id())
            ->with('reportedUser')
            ->latest()
            ->get();

        $blockedUsers = UserBlock::where('blocker_id', auth()->id())
            ->with('blockedUser')
            ->latest()
            ->get();

        return view('reports.index', compact(
            'users',
            'reports',
            'blockedUsers'
        ));
    }

    // Submit a report with screenshot evidence
    public function store(Request $request)
    {
        // Admins cannot submit reports
        abort_unless(auth()->user()->role !== 'admin', 403);

        $data = $request->validate([
            'reported_user_id' => 'required|exists:users,id',
            'description' => 'required|string|max:2000',
            'evidence' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($data['reported_user_id'] == auth()->id()) {
            return back()->withErrors([
                'reported_user_id' => 'You cannot report yourself.'
            ])->withInput();
        }

        $evidencePath = $request->file('evidence')
            ->store('report-evidence', 'public');

        $report = UserReport::create([
            'reporter_id' => auth()->id(),
            'reported_user_id' => $data['reported_user_id'],
            'description' => $data['description'],
            'evidence_path' => $evidencePath,
        ]);

        // Notify all admins when a new report is submitted
        $admins = User::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            NotificationService::sendToUser(
                $admin->id,
                'new_report',
                'A new user report has been submitted and is waiting for your review.'
            );
        }

        return back()->with('success', 'Your report has been submitted successfully.');
    }

    // Block another user
    public function block(Request $request)
    {
        // Admins cannot use the user-side block feature
        abort_unless(auth()->user()->role !== 'admin', 403);

        $data = $request->validate([
            'blocked_user_id' => 'required|exists:users,id',
        ]);

        if ($data['blocked_user_id'] == auth()->id()) {
            return back()->with('error', 'You cannot block yourself.');
        }

        UserBlock::firstOrCreate([
            'blocker_id' => auth()->id(),
            'blocked_user_id' => $data['blocked_user_id'],
        ]);

        return back()->with('success', 'User blocked successfully.');
    }

    // Unblock a user
    public function unblock($id)
    {
        // Admins cannot use the user-side unblock feature
        abort_unless(auth()->user()->role !== 'admin', 403);

        UserBlock::where('blocker_id', auth()->id())
            ->where('blocked_user_id', $id)
            ->delete();

        return back()->with('success', 'User unblocked successfully.');
    }

    // Admin: Display all reports
    public function adminIndex()
    {
        // Only admins can view all reports
        abort_unless(auth()->user()->isAdmin(), 403);

        $reports = UserReport::with([
            'reporter',
            'reportedUser',
            'reviewer'
        ])->latest()->get();

        return view('admin.reports.index', compact('reports'));
    }

    // Admin: Accept or reject a report
    public function review(Request $request, $id)
    {
        // Only admins can accept or reject reports
        abort_unless(auth()->user()->isAdmin(), 403);

        $data = $request->validate([
            'status' => 'required|in:accepted,rejected',
            'admin_note' => 'nullable|string|max:2000',
        ]);

        $report = UserReport::findOrFail($id);

        $report->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Mark the reported user as not safe and notify them when accepted
        if ($data['status'] === 'accepted') {

            User::where('id', $report->reported_user_id)
                ->update(['is_safe' => false]);

            NotificationService::sendToUser(
                $report->reported_user_id,
                'report_accepted',
                'An admin has reviewed a report concerning your account. Your account has been marked as Not Safe.'
            );
        }

        return back()->with('success', 'Report reviewed successfully.');
    }
}
