<?php

namespace Database\Seeders;

use App\Enums\SubmissionStatus;
use App\Models\Announcement;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\AssignmentGraded;
use App\Notifications\EnrolledInCourse;
use App\Notifications\NewAnnouncement;
use App\Notifications\NewSubmission;
use Carbon\CarbonInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed realistic in-app database notifications for students and instructors.
     */
    public function run(): void
    {
        $demoStudent = User::query()->where('email', 'student@lms.test')->first();

        if ($demoStudent) {
            $enrollments = Enrollment::query()
                ->where('user_id', $demoStudent->id)
                ->with('course')
                ->get();

            foreach ($enrollments->take(2) as $index => $enrollment) {
                $this->storeDatabaseNotification(
                    $demoStudent,
                    new EnrolledInCourse($enrollment->course),
                    $enrollment->enrolled_at ?? now()->subDays(14),
                    readAt: $index === 0 ? now()->subDays(10) : null,
                );

                $announcement = Announcement::query()
                    ->where('course_id', $enrollment->course_id)
                    ->with('course')
                    ->latest('created_at')
                    ->first();

                if ($announcement) {
                    $this->storeDatabaseNotification(
                        $demoStudent,
                        new NewAnnouncement($announcement),
                        $announcement->created_at ?? now()->subDays(3),
                        readAt: null,
                    );
                }
            }

            $gradedSubmission = AssignmentSubmission::query()
                ->where('user_id', $demoStudent->id)
                ->where('status', SubmissionStatus::Graded)
                ->with(['assignment.lesson.course'])
                ->first();

            if ($gradedSubmission) {
                $this->storeDatabaseNotification(
                    $demoStudent,
                    new AssignmentGraded($gradedSubmission),
                    $gradedSubmission->graded_at ?? now()->subDays(2),
                    readAt: null,
                );
            }
        }

        $pendingSubmissions = AssignmentSubmission::query()
            ->where('status', SubmissionStatus::Submitted)
            ->with(['user', 'assignment.lesson.course.instructor'])
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        foreach ($pendingSubmissions as $index => $submission) {
            $instructor = $submission->assignment->lesson->course->instructor;

            if (! $instructor) {
                continue;
            }

            $this->storeDatabaseNotification(
                $instructor,
                new NewSubmission($submission),
                $submission->submitted_at ?? now()->subHours(6),
                readAt: $index >= 5 ? now()->subHour() : null,
            );
        }
    }

    private function storeDatabaseNotification(
        User $notifiable,
        Notification $notification,
        CarbonInterface $createdAt,
        ?CarbonInterface $readAt = null,
    ): void {
        $notifiable->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $notification::class,
            'data' => $notification->toArray($notifiable),
            'read_at' => $readAt,
            'created_at' => $createdAt,
            'updated_at' => $readAt ?? $createdAt,
        ]);
    }
}
