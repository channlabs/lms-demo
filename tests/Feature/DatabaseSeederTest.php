<?php

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\User;

it('seeds a populated demo catalog with learning activity', function () {
    $this->seed();

    expect(Category::count())->toBe(6)
        ->and(Course::count())->toBeGreaterThanOrEqual(8)
        ->and(Course::where('status', CourseStatus::Draft)->count())->toBe(1)
        ->and(Enrollment::where('enrolled_at', '>=', now()->subDays(90))->count())->toBeGreaterThan(50)
        ->and(Enrollment::where('status', EnrollmentStatus::Completed)->count())->toBeGreaterThan(0)
        ->and(LessonCompletion::where('completed_at', '>=', now()->subDays(30))->count())->toBeGreaterThan(100)
        ->and(QuizAttempt::whereNotNull('submitted_at')->count())->toBeGreaterThan(0)
        ->and(AssignmentSubmission::where('status', SubmissionStatus::Graded)->count())->toBeGreaterThan(0)
        ->and(CourseReview::avg('rating'))->toBeGreaterThanOrEqual(3);

    Enrollment::with('course')->get()->each(function (Enrollment $enrollment): void {
        $lessonCount = $enrollment->course->lessons()->count();
        $completed = LessonCompletion::where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $enrollment->course->lessons()->pluck('id'))
            ->count();

        expect($enrollment->progress_percent)->toBe((int) floor($completed / $lessonCount * 100));
    });
});

it('gives the demo accounts a dashboard worth looking at', function () {
    $this->seed();

    $student = User::where('email', 'student@lms.test')->sole();
    $instructor = User::where('email', 'instructor@lms.test')->sole();

    $studentCourseIds = $student->enrollments()->pluck('course_id');
    $upcomingUnsubmitted = Assignment::query()
        ->whereHas('lesson', fn ($query) => $query->whereIn('course_id', $studentCourseIds))
        ->where('due_at', '>', now())
        ->whereDoesntHave('submissions', fn ($query) => $query->whereBelongsTo($student))
        ->count();

    expect($studentCourseIds)->toHaveCount(4)
        ->and($student->enrollments()->where('status', EnrollmentStatus::Active)->where('progress_percent', '>', 0)->count())->toBe(3)
        ->and($upcomingUnsubmitted)->toBeGreaterThan(0)
        ->and(Course::whereBelongsTo($instructor, 'instructor')->count())->toBeGreaterThanOrEqual(3)
        ->and(AssignmentSubmission::query()
            ->where('status', SubmissionStatus::Submitted)
            ->whereHas('assignment.lesson.course', fn ($query) => $query->whereBelongsTo($instructor, 'instructor'))
            ->count())->toBeGreaterThan(0);
});
