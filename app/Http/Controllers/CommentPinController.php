<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CommentPinController extends Controller
{
    /**
     * Pin the thread to the top of the discussion.
     */
    public function store(Comment $comment): RedirectResponse
    {
        Gate::authorize('pin', $comment);

        $comment->forceFill(['is_pinned' => true])->save();

        return back();
    }

    /**
     * Unpin the thread.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('pin', $comment);

        $comment->forceFill(['is_pinned' => false])->save();

        return back();
    }
}
