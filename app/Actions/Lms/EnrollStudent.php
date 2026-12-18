<?php

namespace App\Actions\Lms;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\EnrolledInCourse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollStudent
{
    public function __construct(private RecalculateCourseProgress $recalculateCourseProgress) {}

    /**
     * Enroll the student, reactivating a dropped enrollment so earlier progress is kept.
     *
     * Self-enrollment ($enrolledBy null) requires a published course with free seats;
     * instructors and administrators may enroll students regardless.
     *
     * @throws ValidationException
     */
    public function handle(User $student, Course $course, ?User $enrolledBy = null): Enrollment
    {
        return DB::transaction(function () use ($student, $course, $enrolledBy): Enrollment {
            // Serialize enrollments per course so the seat limit cannot be exceeded concurrently.
            Course::query()->whereKey($course->id)->lockForUpdate()->first();

            $enrollment = $student->enrollmentIn($course);

            if ($enrollment?->grantsAccess()) {
                return $enrollment;
            }

            if ($enrolledBy === null) {
                $this->ensureSelfEnrollmentIsOpen($course);
            }

            $enrollment ??= new Enrollment;
            $enrollment->user()->associate($student);
            $enrollment->course()->associate($course);
            $enrollment->enroller()->associate($enrolledBy);
            $enrollment->status = EnrollmentStatus::Active;
            $enrollment->enrolled_at = now();
            $enrollment->save();

            // A reactivated enrollment missed every recalculation while it was dropped.
            if (! $enrollment->wasRecentlyCreated) {
                $enrollment = $this->recalculateCourseProgress->handle($enrollment);
            }

            $student->notify(new EnrolledInCourse($course));

            return $enrollment;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureSelfEnrollmentIsOpen(Course $course): void
    {
        if (! $course->isPublished()) {
            throw ValidationException::withMessages([
                'enrollment' => __('This course is not open for enrollment yet.'),
            ]);
        }

        if ($course->isFull()) {
            throw ValidationException::withMessages([
                'enrollment' => __('This course is full.'),
            ]);
        }
    }
}
