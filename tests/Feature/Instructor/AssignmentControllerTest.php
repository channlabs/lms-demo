<?php

use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Date;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->create();
    $this->assignment = Assignment::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course))->state(['type' => 'assignment']))
        ->create();
});

function assignmentPayload(array $overrides = []): array
{
    return [
        'instructions' => '<p>Build a profile page.</p>',
        'due_at' => '2026-12-01 23:59',
        'max_score' => 50,
        'submission_type' => 'file',
        'allowed_extensions' => 'PDF, .zip',
        'max_file_size_mb' => 5,
        'allow_late' => '1',
        ...$overrides,
    ];
}

it('updates the settings, normalizing extensions and converting the size limit', function () {
    $this->actingAs($this->instructor)
        ->put(route('instructor.assignments.update', $this->assignment), assignmentPayload())
        ->assertSessionHasNoErrors();

    expect($this->assignment->fresh())
        ->max_score->toBe(50)
        ->submission_type->toBe(SubmissionType::File)
        ->allowed_extensions->toBe(['pdf', 'zip'])
        ->max_file_size_kb->toBe(5120)
        ->allow_late->toBeTrue()
        ->due_at->format('Y-m-d H:i')->toBe('2026-12-01 23:59');
});

it('stores a due date sent with a timezone offset as the same moment', function (string $sent) {
    $this->actingAs($this->instructor)
        ->put(route('instructor.assignments.update', $this->assignment), assignmentPayload(['due_at' => $sent]))
        ->assertSessionHasNoErrors();

    expect($this->assignment->fresh()->due_at->equalTo(Date::parse('2026-12-01T16:59:00Z')))->toBeTrue();
})->with([
    'UTC' => '2026-12-01T16:59:00.000Z',
    'WITA' => '2026-12-02T00:59:00+08:00',
]);

it('falls back to the default extensions when none are given', function () {
    $this->actingAs($this->instructor)
        ->put(route('instructor.assignments.update', $this->assignment), assignmentPayload(['allowed_extensions' => '']));

    expect($this->assignment->fresh()->allowed_extensions)->toBeNull();
});

it('rejects executable extensions', function () {
    $this->actingAs($this->instructor)
        ->put(route('instructor.assignments.update', $this->assignment), assignmentPayload(['allowed_extensions' => 'pdf, exe']))
        ->assertSessionHasErrors(['allowed_extensions.1' => 'The extension "exe" is not allowed.']);
});

it('forbids instructors that do not own the course', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->put(route('instructor.assignments.update', $this->assignment), assignmentPayload())
        ->assertForbidden();
});
