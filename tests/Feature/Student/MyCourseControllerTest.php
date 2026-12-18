<?php

use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists the active and completed enrollments of the student', function () {
    $student = User::factory()->student()->create();
    $active = Enrollment::factory()->for($student)->create();
    $completed = Enrollment::factory()->for($student)->completed()->create();
    Enrollment::factory()->for($student)->dropped()->create();
    Enrollment::factory()->create();

    $this->actingAs($student)
        ->get(route('student.courses.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/courses/index')
            ->has('enrollments', 2)
            ->where('enrollments', fn ($enrollments) => collect($enrollments)->pluck('id')->sort()->values()->all() === [$active->id, $completed->id]));
});

it('forbids instructors', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->get(route('student.courses.index'))
        ->assertForbidden();
});
