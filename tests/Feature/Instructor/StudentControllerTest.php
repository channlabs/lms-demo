<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists only the students of the instructor own courses, with progress limited to those courses', function () {
    $instructor = User::factory()->instructor()->create();
    $course = Course::factory()->published()->for($instructor, 'instructor')->create();
    $otherCourse = Course::factory()->published()->create();

    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->for($course)->create(['progress_percent' => 40]);
    Enrollment::factory()->for($student)->for($otherCourse)->completed()->create();
    $droppedStudent = User::factory()->student()->create();
    Enrollment::factory()->for($droppedStudent)->for($course)->dropped()->create();
    Enrollment::factory()->for(User::factory()->student())->for($otherCourse)->create();

    $this->actingAs($instructor)
        ->get(route('instructor.students.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('instructor/students/index')
            ->where('scope', 'own')
            ->has('students.data', 1)
            ->where('students.data.0.id', $student->id)
            ->where('students.data.0.courses_count', 1)
            ->where('students.data.0.completed_count', 0)
            ->where('students.data.0.average_progress', 40)
            ->has('courses', 1));
});

it('lists every student to admins, including those without enrollments', function () {
    $enrolled = User::factory()->student()->create();
    Enrollment::factory()->for($enrolled)->create(['progress_percent' => 60]);
    $notEnrolled = User::factory()->student()->create();
    User::factory()->instructor()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('instructor.students.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('scope', 'platform')
            ->has('students.data', 2)
            ->where('students.data', fn ($students) => collect($students)->pluck('id')->sort()->values()->all() === [$enrolled->id, $notEnrolled->id]));
});

it('filters the students by course', function () {
    $admin = User::factory()->admin()->create();
    $course = Course::factory()->published()->create();
    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->for($course)->create();
    Enrollment::factory()->create();

    $this->actingAs($admin)
        ->get(route('instructor.students.index', ['course' => $course->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.id', $student->id)
            ->where('filters.course', (string) $course->id));
});

it('rejects filtering by a course the instructor does not teach', function () {
    $instructor = User::factory()->instructor()->create();

    $this->actingAs($instructor)
        ->get(route('instructor.students.index', ['course' => Course::factory()->create()->id]))
        ->assertSessionHasErrors('course');
});

it('shows the progress of a student in the instructor own courses only', function () {
    $instructor = User::factory()->instructor()->create();
    $course = Course::factory()->published()->for($instructor, 'instructor')->create();
    $student = User::factory()->student()->create();
    $enrollment = Enrollment::factory()->for($student)->for($course)->create(['progress_percent' => 75]);
    Enrollment::factory()->for($student)->completed()->create();

    $this->actingAs($instructor)
        ->get(route('instructor.students.show', $student))
        ->assertInertia(fn (Assert $page) => $page
            ->component('instructor/students/show')
            ->where('student.id', $student->id)
            ->where('stats.courses', 1)
            ->where('stats.average_progress', 75)
            ->has('enrollments', 1)
            ->where('enrollments.0.id', $enrollment->id));
});

it('hides students who are not enrolled in the instructor courses', function () {
    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->create();

    $this->actingAs(User::factory()->instructor()->create())
        ->get(route('instructor.students.show', $student))
        ->assertNotFound();
});

it('lets admins see the progress of any student', function () {
    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('instructor.students.show', $student))
        ->assertInertia(fn (Assert $page) => $page->has('enrollments', 2));
});

it('only shows students', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('instructor.students.show', User::factory()->instructor()->create()))
        ->assertNotFound();
});

it('forbids students', function () {
    $this->actingAs(User::factory()->student()->create())
        ->get(route('instructor.students.index'))
        ->assertForbidden();
});
