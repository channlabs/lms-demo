<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators are granted every ability through Gate::before.
 */
class CourseReviewPolicy
{
    /**
     * Determine whether the user can review the course (or update their review).
     *
     * Only enrolled students that have worked through at least half of the course may review it.
     */
    public function create(User $user, Course $course): Response
    {
        if (! $user->isStudent()) {
            return Response::deny(__('Only students can leave reviews.'));
        }

        $enrollment = $user->enrollmentIn($course);

        if (! $enrollment?->grantsAccess()) {
            return Response::deny(__('Enroll in this course to leave a review.'));
        }

        if ($enrollment->progress_percent < CourseReview::MINIMUM_PROGRESS) {
            return Response::deny(__('Complete at least :percent% of the course to leave a review.', ['percent' => CourseReview::MINIMUM_PROGRESS]));
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the review.
     */
    public function delete(User $user, CourseReview $review): bool
    {
        return $user->id === $review->user_id;
    }
}
