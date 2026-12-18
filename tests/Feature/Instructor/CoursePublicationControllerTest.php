<?php

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->create();
});

it('publishes a course that has a lesson', function () {
    Lesson::factory()->for(Section::factory()->for($this->course))->create();

    $this->actingAs($this->instructor)
        ->post(route('instructor.courses.publication.store', $this->course))
        ->assertRedirect();

    expect($this->course->fresh())
        ->status->toBe(CourseStatus::Published)
        ->published_at->not->toBeNull();
});

it('refuses to publish a course without lessons', function () {
    Section::factory()->for($this->course)->create();

    $this->actingAs($this->instructor)
        ->post(route('instructor.courses.publication.store', $this->course))
        ->assertSessionHasErrors([
            'publication' => 'Add at least one section and one lesson before publishing the course.',
        ]);

    expect($this->course->fresh()->status)->toBe(CourseStatus::Draft);
});

it('keeps the first publication date when republishing', function () {
    Lesson::factory()->for(Section::factory()->for($this->course))->create();
    $this->course->forceFill(['published_at' => '2026-01-01 00:00:00'])->save();

    $this->actingAs($this->instructor)
        ->post(route('instructor.courses.publication.store', $this->course));

    expect($this->course->fresh()->published_at->toDateString())->toBe('2026-01-01');
});

it('returns a published course to draft', function () {
    $course = Course::factory()->for($this->instructor, 'instructor')->published()->create();

    $this->actingAs($this->instructor)
        ->delete(route('instructor.courses.publication.destroy', $course))
        ->assertRedirect();

    expect($course->fresh()->status)->toBe(CourseStatus::Draft);
});

it('forbids instructors that do not own the course', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->post(route('instructor.courses.publication.store', $this->course))
        ->assertForbidden();
});
