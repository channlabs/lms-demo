<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists the assignments of the instructor with the ungraded ones first', function () {
    $instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($instructor, 'instructor')->create();
    $makeAssignment = fn (): Assignment => Assignment::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course))->state(['type' => 'assignment']))
        ->create();

    $quiet = $makeAssignment();
    $busy = $makeAssignment();
    AssignmentSubmission::factory()->for($busy)->count(2)->create();
    AssignmentSubmission::factory()->for($quiet)->graded()->create();
    Assignment::factory()->create();

    $this->actingAs($instructor)
        ->get(route('instructor.grading.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('instructor/grading/index')
            ->has('assignments', 2)
            ->where('assignments.0.id', $busy->id)
            ->where('assignments.0.ungraded_count', 2)
            ->where('assignments.1.ungraded_count', 0));
});

it('lists the assignments of every course to administrators', function () {
    Assignment::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('instructor.grading.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('scope', 'platform')
            ->has('assignments', 2));
});
