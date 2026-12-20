<?php

namespace App\Http\Controllers;

use App\Models\MissingCase;
use App\Models\ReunionStory;
use Illuminate\Http\Request;

// F5: Reunion Stories
class ReunionStoryController extends Controller
{
    // ---------- Public ----------
    public function index()
    {
        return view('stories.index', [
            'stories' => ReunionStory::published()->with(['missingCase.area', 'author'])->paginate(9),
        ]);
    }

    public function show(Request $request, ReunionStory $story)
    {
        abort_unless($story->canBeViewedBy($request->user()), 403);

        $story->load(['missingCase.area', 'author']);

        return view('stories.show', compact('story'));
    }

    // ---------- Family (the case reporter) ----------
    // The same form is used to write a story and to edit one that is not approved yet
    public function create(Request $request, MissingCase $case)
    {
        abort_unless($case->canHaveStoryBy($request->user()), 403);

        return view('stories.form', ['case' => $case, 'story' => $case->reunionStory]);
    }

    public function store(Request $request, MissingCase $case)
    {
        abort_unless($case->canHaveStoryBy($request->user()), 403);

        $data = $request->validate([
            'title'   => 'required|string|min:5|max:150',
            'content' => 'required|string|min:30|max:5000',
        ]);

        $story = ReunionStory::submitStory($case, $request->user(), $data);

        return redirect()->route('stories.show', $story)
            ->with('success', 'Thank you for sharing. Your story will be public after an admin approves it.');
    }

    public function destroy(Request $request, ReunionStory $story)
    {
        abort_unless($story->canBeDeletedBy($request->user()), 403);

        $story->delete();

        return redirect()->route('stories.index')->with('success', 'Story deleted.');
    }

    // ---------- Admin (role middleware in the route) ----------
    public function adminIndex()
    {
        return view('stories.admin', [
            'stories' => ReunionStory::where('status', 'pending')->with(['missingCase', 'author'])->oldest('updated_at')->get(),
        ]);
    }

    public function approve(Request $request, ReunionStory $story)
    {
        if ($story->status !== 'pending') {
            return back()->with('error', 'Only pending stories can be approved.');
        }

        $story->approveStory($request->user());

        return back()->with('success', 'Story approved. It is now on the front page.');
    }

    public function reject(Request $request, ReunionStory $story)
    {
        if ($story->status !== 'pending') {
            return back()->with('error', 'Only pending stories can be rejected.');
        }

        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);
        $story->rejectStory($data['rejection_reason']);

        return back()->with('success', 'Story rejected. The family can see the reason and edit it.');
    }
}
