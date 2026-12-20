<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Follow;
use App\Models\MissingCase;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// F13: Follow System
class FollowController extends Controller
{
    // "Following" page: what the user follows, plus verified accounts they can follow
    public function index(Request $request)
    {
        $follows = Follow::where('user_id', $request->user()->id)->latest()->get()->groupBy('target_type');
        $ids = fn (string $type) => ($follows[$type] ?? collect())->pluck('target_id');

        return view('follows.index', [
            'cases' => MissingCase::with('area')->whereIn('id', $ids('case'))->get(),
            'areas' => Area::whereIn('id', $ids('area'))->orderBy('area_name')->get(),
            'accounts' => User::whereIn('id', $ids('user'))->orderBy('name')->get(),
            'verifiedAccounts' => User::where('is_verified', true)
                ->where('id', '!=', $request->user()->id)
                ->whereNotIn('id', $ids('user'))
                ->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        [$type, $id] = $this->validTarget($request);

        Follow::followTarget($request->user(), $type, $id);

        // Notify the followed user when someone follows their account
        if ($type === 'user') {
            NotificationService::sendToUser(
                $id,
                'new_follower',
                $request->user()->name.' started following you.',
                route('follows.index')
            );
        }

        return back()->with('success', 'You are now following this '.($type === 'user' ? 'account' : $type).'.');
    }

    public function destroy(Request $request)
    {
        [$type, $id] = $this->validTarget($request);

        Follow::unfollowTarget($request->user(), $type, $id);

        return back()->with('success', 'Unfollowed.');
    }

    // Checks the type and that the target exists. Only verified accounts can be followed.
    private function validTarget(Request $request): array
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(array_keys(Follow::TARGETS))],
            'target_id' => ['required', 'integer'],
        ]);
        $type = $data['target_type'];
        $id = (int) $data['target_id'];

        $exists = match ($type) {
            'case' => MissingCase::whereNotIn('status', ['pending', 'rejected'])->whereKey($id)->exists(),
            'area' => Area::whereKey($id)->exists(),
            'user' => User::where('is_verified', true)->whereKey($id)->where('id', '!=', $request->user()->id)->exists(),
        };
        abort_unless($exists, 404);

        return [$type, $id];
    }
}
