<?php

namespace App\Http\Controllers;

use App\Models\CaseComment;
use App\Support\CaseAccess;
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
        if ($parentId) {
            $parent = CaseComment::findOrFail($parentId);
            abort_unless((int) $parent->case_id === $caseId, 404);
            $parentId = $parent->parent_id ?? $parent->id; // replies stay one level deep
        }

        CaseComment::create([
            'case_id' => $caseId,
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'body' => $data['body'],
            'is_anonymous' => $request->boolean('anonymous'),
        ]);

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
