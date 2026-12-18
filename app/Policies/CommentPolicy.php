<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators are granted every ability through Gate::before.
 */
class CommentPolicy
{
    /**
     * Determine whether the user can post in the lesson's discussion.
     *
     * Course managers always can; students need access to the course (preview visitors cannot post).
     */
    public function create(User $user, Lesson $lesson): Response
    {
        if ($user->can('update', $lesson->course)) {
            return Response::allow();
        }

        if (! $user->enrollmentIn($lesson->course)?->grantsAccess()) {
            return Response::deny(__('Only enrolled students can join the discussion.'));
        }

        return $user->can('view', $lesson)
            ? Response::allow()
            : Response::deny(__('This lesson is locked.'));
    }

    /**
     * Determine whether the user can delete the comment: its author or the course's instructor.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id || $this->moderate($user, $comment);
    }

    /**
     * Determine whether the user can pin or unpin the comment.
     */
    public function pin(User $user, Comment $comment): bool
    {
        return ! $comment->isReply() && $this->moderate($user, $comment);
    }

    /**
     * Determine whether the user manages the course the comment belongs to.
     */
    public function moderate(User $user, Comment $comment): bool
    {
        return $user->can('update', $comment->lesson->course);
    }
}
