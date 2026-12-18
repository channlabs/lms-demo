<?php

namespace App\Policies;

use App\Models\QuizAttempt;
use App\Models\User;

/**
 * Administrators are granted every ability through Gate::before.
 */
class QuizAttemptPolicy
{
    /**
     * Determine whether the user can see the attempt and its result.
     */
    public function view(User $user, QuizAttempt $attempt): bool
    {
        return $user->id === $attempt->user_id
            || $user->can('update', $attempt->quiz->lesson->course);
    }

    /**
     * Determine whether the user can still change answers of the attempt.
     */
    public function answer(User $user, QuizAttempt $attempt): bool
    {
        return $user->id === $attempt->user_id && $attempt->isInProgress();
    }
}
