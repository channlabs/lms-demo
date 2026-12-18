<?php

namespace App\Actions\Lms;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MarkLessonComplete
{
    public function __construct(private RecalculateCourseProgress $recalculateCourseProgress) {}

    /**
     * Record the lesson as completed (once) and refresh the student's course progress.
     */
    public function handle(User $student, Lesson $lesson): ?Enrollment
    {
        return DB::transaction(function () use ($student, $lesson): ?Enrollment {
            $student->lessonCompletions()->firstOrCreate(
                ['lesson_id' => $lesson->id],
                ['completed_at' => now()],
            );

            $enrollment = $student->enrollmentIn($lesson->course);

            return $enrollment?->grantsAccess()
                ? $this->recalculateCourseProgress->handle($enrollment)
                : $enrollment;
        });
    }
}
