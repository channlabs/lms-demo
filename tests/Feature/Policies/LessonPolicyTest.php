<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $section = Section::factory()->for($this->course)->create();
    $this->first = Lesson::factory()->for($section)->create(['position' => 1]);
    $this->second = Lesson::factory()->for($section)->create(['position' => 2]);
    $this->student = User::factory()->student()->create();
});

test('enrolled students can view lessons', function () {
    Enrollment::factory()->for($this->student)->for($this->course)->create();

    expect($this->student->can('view', $this->second))->toBeTrue();
});

test('students that are not enrolled can only view preview lessons', function () {
    $this->second->update(['is_preview' => true]);

    expect($this->student->can('view', $this->first))->toBeFalse()
        ->and($this->student->can('view', $this->second))->toBeTrue();
});

test('dropped students lose access', function () {
    Enrollment::factory()->for($this->student)->for($this->course)->dropped()->create();

    expect($this->student->can('view', $this->first))->toBeFalse();
});

test('lessons of unpublished courses are hidden from everyone but their managers', function () {
    $this->course->forceFill(['status' => 'draft'])->save();
    Enrollment::factory()->for($this->student)->for($this->course)->create();

    expect($this->student->can('view', $this->first))->toBeFalse()
        ->and($this->course->instructor->can('view', $this->first))->toBeTrue()
        ->and(User::factory()->admin()->create()->can('view', $this->first))->toBeTrue();
});

test('sequential courses lock lessons until earlier ones are completed', function () {
    $this->course->update(['is_sequential' => true]);
    Enrollment::factory()->for($this->student)->for($this->course)->create();

    expect($this->student->can('view', $this->first))->toBeTrue()
        ->and($this->student->can('view', $this->second))->toBeFalse();

    LessonCompletion::factory()->for($this->student)->for($this->first)->create();

    expect($this->student->can('view', $this->second))->toBeTrue();
});

test('lessons follow curriculum order across sections', function () {
    $this->course->update(['is_sequential' => true]);
    Enrollment::factory()->for($this->student)->for($this->course)->create();
    $earlierSection = Section::factory()->for($this->course)->create(['position' => 0]);
    $earliest = Lesson::factory()->for($earlierSection)->create(['position' => 5]);

    expect($this->student->can('view', $earliest))->toBeTrue()
        ->and($this->student->can('view', $this->first))->toBeFalse();
});

test('lessons scheduled for later are locked', function () {
    Enrollment::factory()->for($this->student)->for($this->course)->create();
    $this->first->forceFill(['available_at' => now()->addDay()])->save();

    expect($this->student->can('view', $this->first))->toBeFalse();
});

test('students can only mark lessons they can open as complete', function () {
    $this->course->update(['is_sequential' => true]);
    Enrollment::factory()->for($this->student)->for($this->course)->create();

    expect($this->student->can('complete', $this->first))->toBeTrue()
        ->and($this->student->can('complete', $this->second))->toBeFalse();
});

test('quizzes cannot be marked complete manually', function () {
    Enrollment::factory()->for($this->student)->for($this->course)->create();
    $this->first->update(['type' => 'quiz']);

    expect($this->student->can('complete', $this->first))->toBeFalse();
});
