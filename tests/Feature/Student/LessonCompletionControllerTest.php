<?php

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $section = Section::factory()->for($this->course)->create();
    $this->first = Lesson::factory()->for($section)->create(['position' => 1]);
    $this->second = Lesson::factory()->for($section)->create(['position' => 2]);
    $this->student = User::factory()->student()->create();
    $this->enrollment = Enrollment::factory()->for($this->student)->for($this->course)->create();
});

it('records the completion and updates the progress', function () {
    $this->actingAs($this->student)
        ->post(route('lessons.completion.store', $this->first))
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Lesson marked as complete.');

    expect($this->student->lessonCompletions()->pluck('lesson_id')->all())->toBe([$this->first->id])
        ->and($this->enrollment->fresh()->progress_percent)->toBe(50);
});

it('completes the enrollment when every lesson is done', function () {
    $this->actingAs($this->student)->post(route('lessons.completion.store', $this->first));

    $this->actingAs($this->student)
        ->post(route('lessons.completion.store', $this->second))
        ->assertInertiaFlash('toast.message', 'Congratulations! You have completed this course.');

    expect($this->enrollment->fresh())
        ->status->toBe(EnrollmentStatus::Completed)
        ->progress_percent->toBe(100)
        ->completed_at->not->toBeNull();
});

it('does not record the same lesson twice', function () {
    $this->actingAs($this->student)->post(route('lessons.completion.store', $this->first));
    $this->actingAs($this->student)->post(route('lessons.completion.store', $this->first));

    expect($this->student->lessonCompletions()->count())->toBe(1);
});

it('forbids completing a locked lesson', function () {
    $this->course->update(['is_sequential' => true]);

    $this->actingAs($this->student)
        ->post(route('lessons.completion.store', $this->second))
        ->assertForbidden();
});

it('forbids students that are not enrolled', function () {
    $this->actingAs(User::factory()->student()->create())
        ->post(route('lessons.completion.store', $this->first))
        ->assertForbidden();
});

it('forbids instructors', function () {
    $this->actingAs($this->course->instructor)
        ->post(route('lessons.completion.store', $this->first))
        ->assertForbidden();
});
