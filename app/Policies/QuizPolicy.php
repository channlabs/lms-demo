<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators are granted every ability through Gate::before.
 */
class QuizPolicy
{
    /**
     * Determine whether the user can start or resume an attempt.
     */
    public function attempt(User $user, Quiz $quiz): Response
    {
        if (! $user->isStudent() || ! $user->enrollmentIn($quiz->lesson->course)?->grantsAccess()) {
            return Response::deny(__('Only enrolled students can take quizzes.'));
        }

        return $user->can('view', $quiz->lesson)
            ? Response::allow()
            : Response::deny(__('This lesson is locked. Complete the previous lessons first.'));
    }
}
