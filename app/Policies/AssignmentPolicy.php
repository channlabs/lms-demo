<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators are granted every ability through Gate::before.
 */
class AssignmentPolicy
{
    /**
     * Determine whether the user can hand in (or replace) work for the assignment.
     */
    public function submit(User $user, Assignment $assignment): Response
    {
        if (! $user->isStudent() || ! $user->enrollmentIn($assignment->lesson->course)?->grantsAccess()) {
            return Response::deny(__('Only enrolled students can submit assignments.'));
        }

        if ($user->cannot('view', $assignment->lesson)) {
            return Response::deny(__('This lesson is locked. Complete the previous lessons first.'));
        }

        $submission = $assignment->submissions()->whereBelongsTo($user)->first();

        if ($submission?->status === SubmissionStatus::Graded) {
            return Response::deny(__('This assignment has already been graded and cannot be resubmitted.'));
        }

        // Work returned for revision may always be handed in again, even after the deadline.
        if ($assignment->isPastDue() && ! $assignment->allow_late && $submission?->status !== SubmissionStatus::Returned) {
            return Response::deny(__('The submission deadline has passed.'));
        }

        return Response::allow();
    }
}
