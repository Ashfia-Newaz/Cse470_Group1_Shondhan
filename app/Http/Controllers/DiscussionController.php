<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Discussion;
use Illuminate\Http\Request;

// F14: Area Communities and Discussions — discussion part
class DiscussionController extends Controller
{
    public function store(Request $request, Community $community)
    {
        abort_unless($community->hasMember($request->user()), 403, 'Join the community to post.');

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:5000',
        ]);

        $discussion = $community->discussions()->create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('discussions.show', $discussion)->with('success', 'Discussion posted.');
    }

    public function show(Request $request, Discussion $discussion)
    {
        $discussion->load(['community', 'author', 'replies.author']);

        return view('discussions.show', [
            'discussion' => $discussion,
            'isMember' => $discussion->community->hasMember($request->user()),
        ]);
    }

    public function reply(Request $request, Discussion $discussion)
    {
        abort_unless($discussion->community->hasMember($request->user()), 403, 'Join the community to reply.');

        $data = $request->validate(['body' => 'required|string|max:2000']);

        $discussion->replies()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Reply added.');
    }

    public function destroy(Request $request, Discussion $discussion)
    {
        abort_unless($discussion->canBeDeletedBy($request->user()), 403);

        $community = $discussion->community;
        $discussion->delete();

        return redirect()->route('communities.show', $community)->with('success', 'Discussion deleted.');
    }
}
