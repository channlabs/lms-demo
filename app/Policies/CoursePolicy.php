<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Administrators are granted every ability through Gate::before.
 */
class CoursePolicy
{
    /**
     * Determine whether the user can create courses.
     */
    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    /**
     * Determine whether the user can manage the course, its curriculum and its settings.
     */
    public function update(User $user, Course $course): bool
    {
        return $user->id === $course->instructor_id;
    }

    /**
     * Determine whether the user can delete the course.
     */
    public function delete(User $user, Course $course): bool
    {
        return $user->id === $course->instructor_id;
    }
}
