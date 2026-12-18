<?php

namespace App\Http\Controllers;

use App\Models\FoundPerson;
use App\Models\HelperPointTransaction;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Http\Request;

// F10: User Profile and Helper Points
class ProfileController extends Controller
{
    // My profile: points, rank, points history and my name
    public function mine(Request $request)
    {
        return $this->profile($request->user(), true);
    }

    // Someone else's public profile: points and counts only (no history, so anonymous tips stay private)
    public function show(Request $request, User $user)
    {
        return $this->profile($user, $request->user()?->id === $user->id);
    }

    // Class diagram method: +updateProfile()
    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|min:2|max:100']);

        $request->user()->forceFill($data)->save();

        return redirect()->route('profile.mine')->with('success', 'Profile updated.');
    }

    // Top 10 helpers
    public function leaderboard()
    {
        $leaders = User::where('helper_points', '>', 0)
            ->orderByDesc('helper_points')
            ->orderBy('name')
            ->take(10)
            ->get();

        return view('profile.leaderboard', [
            'leaders'  => $leaders,
            'sighting' => HelperPointTransaction::SIGHTING_POINTS,
            'tip'      => HelperPointTransaction::TIP_POINTS,
        ]);
    }

    private function profile(User $user, bool $isOwn)
    {
        return view('profile.show', [
            'profileUser' => $user,
            'isOwn'       => $isOwn,
            // rank 1 = most points; users with 0 points have no rank
            'rank'        => $user->helper_points > 0
                ? User::where('helper_points', '>', $user->helper_points)->count() + 1
                : null,
            'counts'      => [
                'Sightings reported'  => Sighting::where('reporter_id', $user->id)->count(),
                'Sightings confirmed' => Sighting::where('reporter_id', $user->id)->where('status', 'confirmed')->count(),
                'Found person posts'  => FoundPerson::where('reporter_id', $user->id)->count(),
            ],
            'history'     => $isOwn
                ? HelperPointTransaction::where('user_id', $user->id)->latest()->take(20)->get()
                : collect(),
        ]);
    }
}
