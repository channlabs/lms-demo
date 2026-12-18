<?php

namespace App\Policies;

use App\Models\AssignmentSubmission;
use App\Models\User;

/**
 * Administrators are granted every ability through Gate::before.
 */
class AssignmentSubmissionPolicy
{
    /**
     * Determine whether the user can see the submission and download its file.
     */
    public function view(User $user, AssignmentSubmission $submission): bool
    {
        return $user->id === $submission->user_id || $this->grade($user, $submission);
    }

    /**
     * Determine whether the user can grade the submission.
     */
    public function grade(User $user, AssignmentSubmission $submission): bool
    {
        return $user->can('update', $submission->assignment->lesson->course);
    }
}
