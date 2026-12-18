<?php

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Section;
use App\Models\User;
use App\Notifications\EnrolledInCourse;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->student = User::factory()->student()->create();
});

describe('store', function () {
    it('enrolls the student in a published public course', function () {
        Notification::fake();
        $course = Course::factory()->published()->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug))
            ->assertRedirect(route('catalog.show', $course->slug));

        expect($this->student->enrollmentIn($course))
            ->status->toBe(EnrollmentStatus::Active)
            ->enrolled_by->toBeNull();

        Notification::assertSentTo($this->student, EnrolledInCourse::class, fn (EnrolledInCourse $notification) => $notification->course->is($course));
    });

    it('does not create a second enrollment for the same course', function () {
        Notification::fake();
        $enrollment = Enrollment::factory()->for($this->student)->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $enrollment->course->slug));

        expect(Enrollment::count())->toBe(1);
        Notification::assertNothingSent();
    });

    it('reactivates a dropped enrollment and recalculates its kept progress', function () {
        $course = Course::factory()->published()->create();
        [$done] = Lesson::factory()->for(Section::factory()->for($course))->count(2)->create();
        LessonCompletion::factory()->for($this->student)->for($done)->create();
        // Stale: the course had fewer lessons when the student was dropped.
        $enrollment = Enrollment::factory()->for($this->student)->for($course)->dropped()->create(['progress_percent' => 100]);

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug));

        expect($enrollment->fresh())
            ->status->toBe(EnrollmentStatus::Active)
            ->progress_percent->toBe(50);
    });

    it('completes a reactivated enrollment whose lessons are all done', function () {
        $course = Course::factory()->published()->create();
        $lesson = Lesson::factory()->for(Section::factory()->for($course))->create();
        LessonCompletion::factory()->for($this->student)->for($lesson)->create();
        $enrollment = Enrollment::factory()->for($this->student)->for($course)->dropped()->create(['progress_percent' => 100]);

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug));

        expect($enrollment->fresh())
            ->status->toBe(EnrollmentStatus::Completed)
            ->progress_percent->toBe(100);
    });

    it('rejects unpublished courses', function () {
        $course = Course::factory()->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug))
            ->assertSessionHasErrors(['enrollment' => 'This course is not open for enrollment yet.']);
    });

    it('rejects private courses without a code', function () {
        $course = Course::factory()->published()->private()->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug))
            ->assertForbidden();
    });

    it('rejects full courses', function () {
        $course = Course::factory()->published()->create(['max_students' => 1]);
        Enrollment::factory()->for($course)->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug))
            ->assertSessionHasErrors(['enrollment' => 'This course is full.']);
    });

    it('does not count dropped students against the limit', function () {
        $course = Course::factory()->published()->create(['max_students' => 1]);
        Enrollment::factory()->for($course)->dropped()->create();

        $this->actingAs($this->student)
            ->post(route('enrollments.store', $course->slug))
            ->assertSessionHasNoErrors();
    });

    it('forbids instructors', function () {
        $course = Course::factory()->published()->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('enrollments.store', $course->slug))
            ->assertForbidden();
    });

    it('redirects guests to the login page', function () {
        $course = Course::factory()->published()->create();

        $this->post(route('enrollments.store', $course->slug))
            ->assertRedirect(route('login'));
    });
});

describe('store by code', function () {
    it('enrolls the student in the course that owns the code, ignoring case', function () {
        $course = Course::factory()->published()->private()->create(['enroll_code' => 'ABCD2345']);

        $this->actingAs($this->student)
            ->post(route('enrollments.code'), ['code' => ' abcd2345 '])
            ->assertRedirect(route('catalog.show', $course->slug));

        expect($this->student->enrollmentIn($course))->not->toBeNull();
    });

    it('rejects unknown codes', function () {
        $this->actingAs($this->student)
            ->post(route('enrollments.code'), ['code' => 'ZZZZ9999'])
            ->assertSessionHasErrors(['code' => 'Enrollment code not found.']);
    });

    it('rejects codes of unpublished courses', function () {
        Course::factory()->create(['enroll_code' => 'ABCD2345']);

        $this->actingAs($this->student)
            ->post(route('enrollments.code'), ['code' => 'ABCD2345'])
            ->assertSessionHasErrors(['code' => 'Enrollment code not found.']);

        expect(Enrollment::count())->toBe(0);
    });

    it('requires an 8 character code', function () {
        $this->actingAs($this->student)
            ->post(route('enrollments.code'), ['code' => 'ABC'])
            ->assertSessionHasErrors(['code' => 'The enrollment code must be 8 characters.']);
    });
});
