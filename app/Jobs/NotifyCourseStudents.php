<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\NewAnnouncement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/**
 * Notify every student with access to the course about a new announcement, in chunks.
 */
class NotifyCourseStudents implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Announcement $announcement) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        User::query()
            ->where('is_active', true)
            ->whereHas('enrollments', fn (Builder $query) => $query
                ->where('course_id', $this->announcement->course_id)
                ->grantingAccess())
            ->chunkById(200, fn (Collection $students) => Notification::send($students, new NewAnnouncement($this->announcement)));
    }
}
