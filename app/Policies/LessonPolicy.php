<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators are granted every ability through Gate::before.
 */
class LessonPolicy
{
    /**
     * Determine whether the user can open the lesson, stream its video and download its files.
     */
    public function view(User $user, Lesson $lesson): Response
    {
        $course = $lesson->course;

        if ($user->can('update', $course)) {
            return Response::allow();
        }

        if (! $course->isPublished()) {
            return Response::denyAsNotFound();
        }

        $enrollment = $user->enrollmentIn($course);

        if (! $enrollment?->grantsAccess() && ! $lesson->is_preview) {
            return Response::deny(__('Enroll in this course to access its lessons.'), 'not_enrolled');
        }

        if (in_array($lesson->id, $course->progressMapFor($user)['locked'], true)) {
            return Response::deny(__('This lesson is locked. Complete the previous lessons first.'), 'locked');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can mark the lesson as complete.
     */
    public function complete(User $user, Lesson $lesson): Response
    {
        if (! $user->enrollmentIn($lesson->course)?->grantsAccess()) {
            return Response::deny(__('Only enrolled students can mark lessons as complete.'));
        }

        if (! $lesson->isManuallyCompletable()) {
            return Response::deny(__('This lesson is completed automatically once you finish it.'));
        }

        return $this->view($user, $lesson);
    }
}
