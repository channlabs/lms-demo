<?php

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->create();
});

describe('index', function () {
    it('lists the students of the course', function () {
        $enrollment = Enrollment::factory()->for($this->course)->create();
        Enrollment::factory()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.students.index', $this->course))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/courses/students')
                ->has('enrollments.data', 1)
                ->where('enrollments.data.0.id', $enrollment->id)
                ->missing('candidates'));
    });

    it('loads students that can still be added on request', function () {
        $available = User::factory()->student()->create(['name' => 'Budi Santoso']);
        Enrollment::factory()->for($this->course)->for(User::factory()->student()->create(['name' => 'Budi Enrolled']))->create();
        User::factory()->instructor()->create(['name' => 'Budi Instructor']);
        User::factory()->student()->inactive()->create(['name' => 'Budi Inactive']);

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.students.index', [$this->course, 'candidate_search' => 'Budi']))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('candidates', fn (Assert $reload) => $reload
                    ->where('candidates', [
                        ['id' => $available->id, 'name' => 'Budi Santoso', 'email' => $available->email],
                    ])));
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->get(route('instructor.courses.students.index', $this->course))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('enrolls a student manually even when the course is a full draft', function () {
        $this->course->update(['max_students' => 1]);
        Enrollment::factory()->for($this->course)->create();
        $student = User::factory()->student()->create();

        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.students.store', $this->course), ['user_id' => $student->id])
            ->assertSessionHasNoErrors();

        expect($student->enrollmentIn($this->course))
            ->status->toBe(EnrollmentStatus::Active)
            ->enrolled_by->toBe($this->instructor->id);
    });

    it('only accepts active students', function (array $states) {
        $user = User::factory()->state($states)->create();

        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.students.store', $this->course), ['user_id' => $user->id])
            ->assertSessionHasErrors(['user_id' => 'Select an active student.']);
    })->with([
        'instructor' => [['role' => 'instructor']],
        'inactive student' => [['role' => 'student', 'is_active' => false]],
    ]);

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('instructor.courses.students.store', $this->course), ['user_id' => User::factory()->student()->create()->id])
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('drops the student but keeps the enrollment record', function () {
        $enrollment = Enrollment::factory()->for($this->course)->create(['progress_percent' => 30]);

        $this->actingAs($this->instructor)
            ->delete(route('instructor.enrollments.destroy', $enrollment))
            ->assertRedirect();

        expect($enrollment->fresh())
            ->status->toBe(EnrollmentStatus::Dropped)
            ->progress_percent->toBe(30);
    });

    it('forbids instructors that do not own the course', function () {
        $enrollment = Enrollment::factory()->for($this->course)->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->delete(route('instructor.enrollments.destroy', $enrollment))
            ->assertForbidden();
    });
});
