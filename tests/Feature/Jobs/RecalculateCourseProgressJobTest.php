<?php

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Section;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $this->section = Section::factory()->for($this->course)->create();
    $this->lesson = Lesson::factory()->for($this->section)->create();
    $this->enrollment = Enrollment::factory()->for($this->course)->create();
    LessonCompletion::factory()->for($this->enrollment->user)->for($this->lesson)->create();
});

it('lowers the progress when a lesson is added, keeping finished courses finished', function () {
    $this->enrollment->update(['status' => EnrollmentStatus::Completed, 'progress_percent' => 100, 'completed_at' => now()]);

    Lesson::factory()->for($this->section)->create();

    expect($this->enrollment->fresh())
        ->progress_percent->toBe(50)
        ->status->toBe(EnrollmentStatus::Completed);
});

it('raises the progress when an unfinished lesson is removed', function () {
    $unfinished = Lesson::factory()->for($this->section)->create();
    expect($this->enrollment->fresh()->progress_percent)->toBe(50);

    $unfinished->delete();

    expect($this->enrollment->fresh())
        ->progress_percent->toBe(100)
        ->status->toBe(EnrollmentStatus::Completed);
});
