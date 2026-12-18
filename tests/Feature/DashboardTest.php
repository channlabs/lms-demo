<?php

use App\Actions\Lms\BuildStudentDashboard;
use App\Actions\Lms\BuildTeachingDashboard;
use App\Enums\LessonType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('students see their learning overview', function () {
    $this->freezeTime();
    $student = User::factory()->student()->create();

    $activeCourse = Course::factory()->published()->create();
    $completedCourse = Course::factory()->published()->create();
    $droppedCourse = Course::factory()->published()->create();
    $dueSoon = Assignment::factory()->create([
        'lesson_id' => Lesson::factory()->for(Section::factory()->for($activeCourse))->state(['type' => LessonType::Assignment]),
        'due_at' => now()->addDays(2),
    ]);
    $submitted = Assignment::factory()->create([
        'lesson_id' => Lesson::factory()->for(Section::factory()->for($activeCourse))->state(['type' => LessonType::Assignment]),
        'due_at' => now()->addDays(3),
    ]);
    AssignmentSubmission::factory()->for($submitted)->for($student)->create();
    Assignment::factory()->create([
        'lesson_id' => Lesson::factory()->for(Section::factory()->for($activeCourse))->state(['type' => LessonType::Assignment]),
        'due_at' => now()->subDay(),
    ]);
    Assignment::factory()->create([
        'lesson_id' => Lesson::factory()->for(Section::factory()->for($droppedCourse))->state(['type' => LessonType::Assignment]),
        'due_at' => now()->addDay(),
    ]);

    $lesson = Lesson::factory()->for(Section::factory()->for($activeCourse))->create();

    // Created after the lessons, since adding a lesson recalculates the progress of existing enrollments.
    Enrollment::factory()->for($student)->for($activeCourse)->create(['progress_percent' => 40]);
    Enrollment::factory()->for($student)->for($completedCourse)->completed()->create();
    Enrollment::factory()->for($student)->for($droppedCourse)->dropped()->create();

    LessonCompletion::factory()->for($student)->for($lesson)->create(['completed_at' => now()->subDays(2)]);
    LessonCompletion::factory()->for($student)->create(['completed_at' => now()->subDays(10)]);
    LessonCompletion::factory()->create(['completed_at' => now()]);

    QuizAttempt::factory()->for($student)->submitted(80)->create();
    QuizAttempt::factory()->for($student)->submitted(60, false)->create();
    QuizAttempt::factory()->for($student)->create();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('view', 'student')
            ->where('student.stats', [
                'in_progress' => 1,
                'completed' => 1,
                'lessons_completed' => 2,
                'lessons_this_week' => 1,
                'average_quiz_score' => 70,
                'upcoming_deadlines' => 1,
            ])
            ->has('student.activity', BuildStudentDashboard::ACTIVITY_DAYS)
            ->where('student.activity.27', ['date' => now()->subDays(2)->toDateString(), 'lessons' => 1])
            ->has('student.continue_learning', 1)
            ->where('student.continue_learning.0.course.slug', $activeCourse->slug)
            ->where('student.continue_learning.0.progress', 40)
            ->has('student.deadlines', 1)
            ->where('student.deadlines.0.id', $dueSoon->id));
});

test('instructors see the teaching overview of their own courses only', function () {
    $this->freezeTime();
    $instructor = User::factory()->instructor()->create();
    $course = Course::factory()->published()->for($instructor, 'instructor')->create();
    Course::factory()->for($instructor, 'instructor')->create();
    $otherCourse = Course::factory()->published()->create();

    $assignment = Assignment::factory()->create([
        'lesson_id' => Lesson::factory()->for(Section::factory()->for($course))->state(['type' => LessonType::Assignment]),
    ]);

    // Created after the lesson, since adding a lesson recalculates the progress of existing enrollments.
    Enrollment::factory()->for($course)->create(['enrolled_at' => now()->subDays(3), 'progress_percent' => 50]);
    Enrollment::factory()->for($course)->completed()->create(['enrolled_at' => now()->subDays(45)]);
    Enrollment::factory()->for($course)->dropped()->create(['enrolled_at' => now()->subDays(5)]);
    Enrollment::factory()->for($otherCourse)->create();

    $pending = AssignmentSubmission::factory()->for($assignment)->create();
    AssignmentSubmission::factory()->for($assignment)->graded()->create();
    AssignmentSubmission::factory()->create();

    CourseReview::factory()->for($course)->create(['rating' => 5]);
    CourseReview::factory()->for($course)->create(['rating' => 4]);
    CourseReview::factory()->for($otherCourse)->create(['rating' => 1]);

    $this->actingAs($instructor)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('view', 'teaching')
            ->where('scope', 'own')
            ->where('teaching.stats', [
                'courses' => 2,
                'published_courses' => 1,
                'students' => 2,
                'new_enrollments' => 2,
                'previous_enrollments' => 1,
                'completion_rate' => 50,
                'pending_grading' => 1,
                'average_rating' => 4.5,
                'reviews_count' => 2,
            ])
            ->has('teaching.enrollment_trend', BuildTeachingDashboard::TREND_DAYS)
            ->where('teaching.enrollment_trend.86', ['date' => now()->subDays(3)->toDateString(), 'enrollments' => 1])
            ->where('teaching.top_courses', [
                ['id' => $course->id, 'title' => $course->title, 'students' => 2, 'average_progress' => 75],
            ])
            ->has('teaching.pending_submissions', 1)
            ->where('teaching.pending_submissions.0.id', $pending->id));
});

test('admins see the teaching overview of every course', function () {
    Enrollment::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('view', 'teaching')
            ->where('scope', 'platform')
            ->where('teaching.stats.courses', 2)
            ->where('teaching.stats.students', 2));
});
