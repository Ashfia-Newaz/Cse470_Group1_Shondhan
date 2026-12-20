<?php

namespace App\Http\Controllers;

use App\Models\CaseComment;
use App\Models\MissingCase;
use App\Support\CaseAccess;
use App\Services\NotificationService;
use Illuminate\Http\Request;

// F17: Comments (public, can be anonymous, one level of replies)
class CaseCommentController extends Controller
{
    // Standalone page: /cases/{caseId}/discussion (Member 1 can also @include the partial)
    public function index(int $caseId)
    {
        abort_unless(CaseAccess::exists($caseId), 404);

        return view('comments.index', ['caseId' => $caseId]);
    }

    public function store(Request $request, int $caseId)
    {
        abort_unless(CaseAccess::exists($caseId), 404);

        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'parent_id' => 'nullable|integer|exists:case_comments,id',
        ]);

        $parentId = $data['parent_id'] ?? null;

        // Determine who should receive the notification
        if ($parentId) {
            $parent = CaseComment::findOrFail($parentId);

            abort_unless((int) $parent->case_id === $caseId, 404);

            // Notify the original comment author when someone replies
            $notificationUserId = $parent->user_id;

            $parentId = $parent->parent_id ?? $parent->id;
        } else {
            // Notify the person who reported the case for a new comment
            $case = MissingCase::findOrFail($caseId);
            $notificationUserId = $case->reporter_id;
        }

        $comment = CaseComment::create([
            'case_id' => $caseId,
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'body' => $data['body'],
            'is_anonymous' => $request->boolean('anonymous'),
        ]);

        // Send a private notification, excluding the person who commented
        if ($notificationUserId && (int) $notificationUserId !== (int) $request->user()->id) {

            NotificationService::sendToUser(
                $notificationUserId,
                'case_comment',
                'Someone commented on or replied to your missing-person case discussion.',
                route('cases.show', $caseId)
            );
        }

        return back()->with('success', 'Comment posted.');
    }

    public function destroy(Request $request, CaseComment $comment)
    {
        abort_unless($comment->canBeDeletedBy($request->user()), 403);

        CaseComment::where('parent_id', $comment->id)->delete();
        $comment->delete();

        return back()->with('success', 'Comment deleted.');
    }
}

