<?php

namespace App\Actions\Lms;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * @phpstan-type TeachingStats array{courses: int, published_courses: int, students: int, new_enrollments: int, previous_enrollments: int, completion_rate: int|null, pending_grading: int, average_rating: float|null, reviews_count: int}
 * @phpstan-type TopCourse array{id: int, title: string, students: int, average_progress: int}
 * @phpstan-type PendingSubmission array{id: int, assignment_id: int, student: string, lesson_title: string, course_title: string, submitted_at: string, is_late: bool}
 */
class BuildTeachingDashboard
{
    /**
     * Number of days covered by the enrollment trend.
     */
    public const int TREND_DAYS = 90;

    /**
     * Summarize enrollments, grading work and ratings of the instructor's courses, or of every course when no instructor is given.
     *
     * New enrollments compare the last 30 days with the 30 days before.
     *
     * @return array{stats: TeachingStats, enrollment_trend: list<array{date: string, enrollments: int}>, top_courses: list<TopCourse>, pending_submissions: list<PendingSubmission>}
     */
    public function handle(?User $instructor): array
    {
        $courseIds = Course::query()
            ->when($instructor, fn (Builder $query) => $query->where('instructor_id', $instructor->id))
            ->pluck('id');

        $enrollments = fn (): Builder => Enrollment::query()->whereIn('course_id', $courseIds);

        $accessCount = $enrollments()->grantingAccess()->count();
        $completedCount = $enrollments()->where('status', EnrollmentStatus::Completed)->count();

        $pendingSubmissions = AssignmentSubmission::query()
            ->where('status', SubmissionStatus::Submitted)
            ->whereHas('assignment.lesson', fn (Builder $query) => $query->whereIn('course_id', $courseIds));

        $reviews = CourseReview::query()->whereIn('course_id', $courseIds);
        $averageRating = $reviews->clone()->avg('rating');

        return [
            'stats' => [
                'courses' => $courseIds->count(),
                'published_courses' => Course::query()->whereIn('id', $courseIds)->where('status', CourseStatus::Published)->count(),
                'students' => $enrollments()->grantingAccess()->distinct()->count('user_id'),
                'new_enrollments' => $enrollments()->where('enrolled_at', '>=', now()->subDays(30))->count(),
                'previous_enrollments' => $enrollments()->whereBetween('enrolled_at', [now()->subDays(60), now()->subDays(30)])->count(),
                'completion_rate' => $accessCount > 0 ? (int) round($completedCount / $accessCount * 100) : null,
                'pending_grading' => $pendingSubmissions->clone()->count(),
                'average_rating' => $averageRating !== null ? round((float) $averageRating, 1) : null,
                'reviews_count' => $reviews->clone()->count(),
            ],
            'enrollment_trend' => $this->enrollmentTrend($enrollments()),
            'top_courses' => $this->topCourses($courseIds),
            'pending_submissions' => $pendingSubmissions
                ->with(['user:id,name', 'assignment.lesson.course:id,title'])
                ->oldest('submitted_at')
                ->limit(5)
                ->get()
                ->map(fn (AssignmentSubmission $submission): array => [
                    'id' => $submission->id,
                    'assignment_id' => $submission->assignment_id,
                    'student' => $submission->user->name,
                    'lesson_title' => $submission->assignment->lesson->title,
                    'course_title' => $submission->assignment->lesson->course->title,
                    'submitted_at' => $submission->submitted_at->toIso8601String(),
                    'is_late' => $submission->is_late,
                ])
                ->all(),
        ];
    }

    /**
     * Count the enrollments of each day, including the days without any.
     *
     * @param  Builder<Enrollment>  $enrollments
     * @return list<array{date: string, enrollments: int}>
     */
    private function enrollmentTrend(Builder $enrollments): array
    {
        $start = now()->subDays(self::TREND_DAYS - 1)->startOfDay();

        $countsPerDay = $enrollments
            ->where('enrolled_at', '>=', $start)
            ->pluck('enrolled_at')
            ->countBy(fn (CarbonInterface $enrolledAt): string => $enrolledAt->toDateString());

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(function (int $offset) use ($start, $countsPerDay): array {
                $date = $start->copy()->addDays($offset)->toDateString();

                return ['date' => $date, 'enrollments' => $countsPerDay->get($date, 0)];
            })
            ->all();
    }

    /**
     * The five courses with the most students.
     *
     * @param  Collection<int, int>  $courseIds
     * @return list<TopCourse>
     */
    private function topCourses(Collection $courseIds): array
    {
        return Course::query()
            ->whereIn('id', $courseIds)
            ->withCount(['enrollments as students_count' => fn (Builder $query) => $query->grantingAccess()])
            ->withAvg(['enrollments as average_progress' => fn (Builder $query) => $query->grantingAccess()], 'progress_percent')
            ->orderByDesc('students_count')
            ->orderBy('title')
            ->limit(5)
            ->get(['id', 'title'])
            ->filter(fn (Course $course): bool => $course->getAttribute('students_count') > 0)
            ->map(fn (Course $course): array => [
                'id' => $course->id,
                'title' => $course->title,
                'students' => (int) $course->getAttribute('students_count'),
                'average_progress' => (int) round((float) $course->getAttribute('average_progress')),
            ])
            ->values()
            ->all();
    }
}
