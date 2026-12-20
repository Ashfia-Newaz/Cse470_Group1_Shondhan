<?php

namespace App\Http\Controllers;

use App\Models\OfficialVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\NotificationService;
// F16: Official Account Verification and Badge
class OfficialVerificationController extends Controller
{
    // ---------- User side ----------
    public function create(Request $request)
    {
        $latest = OfficialVerification::where('user_id', $request->user()->id)->latest()->first();

        return view('verification.create', ['latest' => $latest]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->is_verified) {
            return back()->with('error', 'Your account is already verified.');
        }
        if (OfficialVerification::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already have a request waiting for review.');
        }

        $data = $request->validate([
            'organization' => 'required|string|max:150',
            'designation' => 'required|string|max:100',
            'id_number' => 'required|string|max:100',
            'note' => 'nullable|string|max:1000',
            'proof' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Private disk (storage/app/private): ID proof must never be public
        $path = $request->file('proof')->store('verification-proofs', 'local');

        OfficialVerification::create([
            'user_id' => $user->id,
            'organization' => $data['organization'],
            'designation' => $data['designation'],
            'id_number' => $data['id_number'],
            'note' => $data['note'] ?? null,
            'proof_path' => $path,
        ]);

        return redirect()->route('verification.create')->with('success', 'Request sent. An admin will review it.');
    }

    // ---------- Admin side ----------
    public function adminIndex(Request $request)
    {
        $this->ensureAdmin($request);

        return view('verification.admin', [
            'pending' => OfficialVerification::with('user')->where('status', 'pending')->oldest()->get(),
            'reviewed' => OfficialVerification::with(['user', 'reviewer'])->where('status', '!=', 'pending')->latest('reviewed_at')->limit(20)->get(),
        ]);
    }

    public function proof(Request $request, OfficialVerification $verification)
    {
        $this->ensureAdmin($request);
        abort_unless(Storage::disk('local')->exists($verification->proof_path), 404);

        return response()->file(Storage::disk('local')->path($verification->proof_path));
    }

    public function approve(Request $request, OfficialVerification $verification)
    {
        $this->ensureAdmin($request);

        $verification->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $user = $verification->user;
        $user->forceFill([
            'role' => $user->role === 'admin' ? 'admin' : 'official',
            'is_verified' => true,
        ])->save();
        NotificationService::sendToUser(
            $user->id,
            'official_approved',
             'Congratulations! Your account has been verified as an official.',
            route('verification.create')
        );
        return back()->with('success', $user->name.' is now a verified official.');
    }

    public function reject(Request $request, OfficialVerification $verification)
    {
        $this->ensureAdmin($request);

        $data = $request->validate(['admin_note' => 'required|string|max:1000']);

        $verification->update($data + [
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Request rejected.');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403);
    }
}
