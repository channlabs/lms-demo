<?php

namespace App\Actions\Lms;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\LessonCompletion;

class RecalculateCourseProgress
{
    /**
     * Store the share of completed lessons on the enrollment and complete it at 100%.
     *
     * A completed enrollment stays completed when lessons are added later; only its percentage changes.
     */
    public function handle(Enrollment $enrollment): Enrollment
    {
        $lessonIds = $enrollment->course->lessons()->pluck('id');

        $completedCount = $lessonIds->isEmpty() ? 0 : LessonCompletion::query()
            ->where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $lessonIds)
            ->count();

        $enrollment->progress_percent = $lessonIds->isEmpty()
            ? 0
            : (int) floor($completedCount / $lessonIds->count() * 100);

        if ($enrollment->progress_percent === 100 && $enrollment->status === EnrollmentStatus::Active) {
            $enrollment->status = EnrollmentStatus::Completed;
            $enrollment->completed_at = now();
        }

        $enrollment->save();

        return $enrollment;
    }
}
