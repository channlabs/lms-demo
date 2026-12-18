<?php

namespace App\Jobs;

use App\Actions\Lms\RecalculateCourseProgress;
use App\Models\Enrollment;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Refresh every enrollment of a course after its curriculum changed size.
 */
class RecalculateCourseProgressJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $courseId) {}

    /**
     * Collapse repeated dispatches (e.g. deleting a section with many lessons) into one run. The lock is
     * released when the job starts, so a change made while it runs still queues a fresh recalculation.
     */
    public function uniqueId(): string
    {
        return (string) $this->courseId;
    }

    /**
     * Execute the job.
     */
    public function handle(RecalculateCourseProgress $recalculateCourseProgress): void
    {
        Enrollment::query()
            ->where('course_id', $this->courseId)
            ->grantingAccess()
            ->with('course')
            ->lazyById()
            ->each(fn (Enrollment $enrollment) => $recalculateCourseProgress->handle($enrollment));
    }
}
