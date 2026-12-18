<?php

use App\Models\Course;
use App\Models\User;

it('replaces the enrollment code', function () {
    $instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($instructor, 'instructor')->create(['enroll_code' => 'OLDCODE1']);

    $this->actingAs($instructor)
        ->put(route('instructor.courses.enroll-code.update', $course))
        ->assertRedirect();

    expect($course->fresh()->enroll_code)
        ->not->toBe('OLDCODE1')
        ->toMatch('/^[A-Z2-9]{8}$/');
});

it('forbids instructors that do not own the course', function () {
    $course = Course::factory()->create();

    $this->actingAs(User::factory()->instructor()->create())
        ->put(route('instructor.courses.enroll-code.update', $course))
        ->assertForbidden();
});
