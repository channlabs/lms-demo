<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Lesson;
use App\Notifications\CommentReplied;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CommentController extends Controller
{
    /**
     * Post a comment or a reply in the lesson's discussion.
     */
    public function store(StoreCommentRequest $request, Lesson $lesson): RedirectResponse
    {
        $comment = $lesson->comments()->make(['body' => trim($request->validated('body'))]);
        $comment->user()->associate($request->user());
        $comment->parent_id = $request->validated('parent_id');
        $comment->save();

        $threadAuthor = $comment->parent?->user;

        if ($threadAuthor && $threadAuthor->isNot($request->user())) {
            $threadAuthor->notify(new CommentReplied($comment));
        }

        return back();
    }

    /**
     * Remove the comment. Threads that still have replies remain visible as a placeholder.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Comment deleted.')]);

        return back();
    }
}
