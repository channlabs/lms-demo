<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->published()->create(['title' => 'Web Basics']);
    $section = Section::factory()->for($this->course)->create();
    Lesson::factory()->for($section)->create(['position' => 1]);
    $this->quiz = Quiz::factory()->for(Lesson::factory()->for($section)->state(['type' => 'quiz', 'position' => 2, 'title' => 'Quiz 1']))->create();
    $this->assignment = Assignment::factory()->for(Lesson::factory()->for($section)->state(['type' => 'assignment', 'position' => 3, 'title' => 'Assignment 1']))->create(['max_score' => 50]);

    $this->budi = User::factory()->student()->create(['name' => 'Budi', 'email' => 'budi@example.com']);
    $this->citra = User::factory()->student()->create(['name' => 'Citra']);
    Enrollment::factory()->for($this->budi)->for($this->course)->create(['progress_percent' => 67]);
    Enrollment::factory()->for($this->citra)->for($this->course)->create();
    Enrollment::factory()->for($this->course)->dropped()->create();

    QuizAttempt::factory()->for($this->quiz)->for($this->budi)->submitted(60, false)->create();
    QuizAttempt::factory()->for($this->quiz)->for($this->budi)->submitted(90)->create(['attempt_number' => 2]);
    AssignmentSubmission::factory()->for($this->assignment)->for($this->budi)->graded(40)->create();
    AssignmentSubmission::factory()->for($this->assignment)->for($this->citra)->create();
});

it('shows the best quiz result, graded assignments and the average for active students', function () {
    $this->actingAs($this->instructor)
        ->get(route('instructor.courses.gradebook.show', $this->course))
        ->assertInertia(fn (Assert $page) => $page
            ->component('instructor/courses/gradebook')
            ->missing('gradebook')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('gradebook.columns', 2)
                ->where('gradebook.columns.0.title', 'Quiz 1')
                ->has('gradebook.rows', 2)
                ->where('gradebook.rows.0.user.name', 'Budi')
                ->where('gradebook.rows.0.cells.lesson-'.$this->quiz->lesson_id.'.label', '90%')
                ->where('gradebook.rows.0.cells.lesson-'.$this->assignment->lesson_id.'.label', '40/50')
                ->where('gradebook.rows.0.average', 85)
                ->where('gradebook.rows.1.cells.lesson-'.$this->assignment->lesson_id.'.state', 'pending')
                ->where('gradebook.rows.1.average', null)));
});

it('exports the gradebook as CSV', function () {
    $response = $this->actingAs($this->instructor)
        ->get(route('instructor.courses.gradebook.export', $this->course))
        ->assertOk()
        ->assertDownload('grades-web-basics-'.now()->format('Ymd').'.csv');

    $lines = explode("\n", trim(str_replace("\u{FEFF}", '', $response->streamedContent())));

    expect($lines[0])->toBe('Name;Email;Status;"Progress (%)";"Quiz 1";"Assignment 1";"Average (%)"')
        ->and($lines[1])->toBe('Budi;budi@example.com;Active;67;90%;40/50;85');
});

it('forbids instructors that do not own the course', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->get(route('instructor.courses.gradebook.export', $this->course))
        ->assertForbidden();
});
