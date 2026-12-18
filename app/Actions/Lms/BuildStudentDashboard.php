<?php

namespace App\Actions\Lms;

use App\Enums\EnrollmentStatus;
use App\Enums\QuizAttemptStatus;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type StudentStats array{in_progress: int, completed: int, lessons_completed: int, lessons_this_week: int, average_quiz_score: float|null, upcoming_deadlines: int}
 * @phpstan-type ContinueLearning array{id: int, progress: int, lessons_count: int, last_lesson_title: string|null, course: array{title: string, slug: string, thumbnail_url: string|null}}
 * @phpstan-type Deadline array{id: int, lesson_id: int, lesson_title: string, course_title: string, course_slug: string, due_at: string}
 */
class BuildStudentDashboard
{
    /**
     * Number of days covered by the learning activity chart.
     */
    public const int ACTIVITY_DAYS = 30;

    /**
     * Summarize the student's progress, recent learning activity and upcoming assignment deadlines.
     *
     * @return array{stats: StudentStats, activity: list<array{date: string, lessons: int}>, continue_learning: list<ContinueLearning>, deadlines: list<Deadline>}
     */
    public function handle(User $student): array
    {
        $enrollments = $student->enrollments()
            ->grantingAccess()
            ->whereHas('course')
            ->get(['id', 'course_id', 'status']);

        $activeCourseIds = $enrollments
            ->where('status', EnrollmentStatus::Active)
            ->pluck('course_id');

        $upcomingAssignments = Assignment::query()
            ->whereHas('lesson', fn (Builder $query) => $query->whereIn('course_id', $activeCourseIds))
            ->where('due_at', '>=', now())
            ->whereDoesntHave('submissions', fn (Builder $query) => $query->where('user_id', $student->id));

        $averageQuizScore = QuizAttempt::query()
            ->where('user_id', $student->id)
            ->where('status', '!=', QuizAttemptStatus::InProgress)
            ->avg('percentage');

        return [
            'stats' => [
                'in_progress' => $activeCourseIds->count(),
                'completed' => $enrollments->where('status', EnrollmentStatus::Completed)->count(),
                'lessons_completed' => $student->lessonCompletions()->count(),
                'lessons_this_week' => $student->lessonCompletions()->where('completed_at', '>=', now()->subDays(7))->count(),
                'average_quiz_score' => $averageQuizScore !== null ? round((float) $averageQuizScore, 1) : null,
                'upcoming_deadlines' => $upcomingAssignments->clone()->count(),
            ],
            'activity' => $this->activity($student),
            'continue_learning' => $student->enrollments()
                ->where('status', EnrollmentStatus::Active)
                ->whereHas('course')
                ->with(['course' => fn ($query) => $query->withCount('lessons'), 'lastLesson:id,title'])
                ->latest('updated_at')
                ->limit(4)
                ->get()
                ->map(fn (Enrollment $enrollment): array => [
                    'id' => $enrollment->id,
                    'progress' => $enrollment->progress_percent,
                    'lessons_count' => (int) $enrollment->course->getAttribute('lessons_count'),
                    'last_lesson_title' => $enrollment->lastLesson?->title,
                    'course' => [
                        'title' => $enrollment->course->title,
                        'slug' => $enrollment->course->slug,
                        'thumbnail_url' => $enrollment->course->thumbnail_url,
                    ],
                ])
                ->all(),
            'deadlines' => $upcomingAssignments
                ->with('lesson.course:id,title,slug')
                ->orderBy('due_at')
                ->limit(5)
                ->get()
                ->map(fn (Assignment $assignment): array => [
                    'id' => $assignment->id,
                    'lesson_id' => $assignment->lesson_id,
                    'lesson_title' => $assignment->lesson->title,
                    'course_title' => $assignment->lesson->course->title,
                    'course_slug' => $assignment->lesson->course->slug,
                    'due_at' => $assignment->due_at->toIso8601String(),
                ])
                ->all(),
        ];
    }

    /**
     * Count the lessons completed on each day, including the days without any.
     *
     * @return list<array{date: string, lessons: int}>
     */
    private function activity(User $student): array
    {
        $start = now()->subDays(self::ACTIVITY_DAYS - 1)->startOfDay();

        $countsPerDay = LessonCompletion::query()
            ->where('user_id', $student->id)
            ->where('completed_at', '>=', $start)
            ->pluck('completed_at')
            ->countBy(fn (CarbonInterface $completedAt): string => $completedAt->toDateString());

        return collect(range(0, self::ACTIVITY_DAYS - 1))
            ->map(function (int $offset) use ($start, $countsPerDay): array {
                $date = $start->copy()->addDays($offset)->toDateString();

                return ['date' => $date, 'lessons' => $countsPerDay->get($date, 0)];
            })
            ->all();
    }
}
