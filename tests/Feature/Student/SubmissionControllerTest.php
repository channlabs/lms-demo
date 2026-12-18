<?php

use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use App\Notifications\NewSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->course = Course::factory()->published()->create();
    $this->lesson = Lesson::factory()->for(Section::factory()->for($this->course))->create(['type' => 'assignment']);
    $this->assignment = Assignment::factory()->for($this->lesson)->create([
        'submission_type' => SubmissionType::Both,
        'allowed_extensions' => ['pdf', 'zip'],
        'max_file_size_kb' => 1024,
        'due_at' => now()->addDay(),
    ]);
    $this->student = User::factory()->student()->create();
    Enrollment::factory()->for($this->student)->for($this->course)->create();
});

it('stores the file privately, completes the lesson and notifies the instructor', function () {
    Notification::fake();

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), [
            'file' => UploadedFile::fake()->create('report.pdf', 200, 'application/pdf'),
            'text_content' => 'Notes for the instructor',
        ])
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Assignment submitted.');

    $submission = AssignmentSubmission::sole();

    expect($submission)
        ->file_name->toBe('report.pdf')
        ->text_content->toBe('Notes for the instructor')
        ->status->toBe(SubmissionStatus::Submitted)
        ->is_late->toBeFalse()
        ->and($this->student->lessonCompletions()->where('lesson_id', $this->lesson->id)->exists())->toBeTrue();
    Storage::disk('local')->assertExists($submission->file_path);
    Notification::assertSentTo($this->course->instructor, NewSubmission::class, fn (NewSubmission $notification) => $notification->submission->is($submission));
});

it('requires some work to be handed in', function () {
    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => '  '])
        ->assertSessionHasErrors(['file' => 'Upload a file or write your answer.']);
});

it('rejects files with other extensions or that are too large', function (UploadedFile $file) {
    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['file' => $file])
        ->assertSessionHasErrors('file');
})->with([
    'wrong extension' => fn () => UploadedFile::fake()->create('script.exe', 10),
    'too large' => fn () => UploadedFile::fake()->create('large.pdf', 2048, 'application/pdf'),
]);

it('prohibits text for file-only assignments', function () {
    $this->assignment->update(['submission_type' => SubmissionType::File]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), [
            'file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'),
            'text_content' => 'text',
        ])
        ->assertSessionHasErrors('text_content');
});

it('replaces the previous file on resubmission', function () {
    $this->actingAs($this->student)->post(route('submissions.store', $this->assignment), [
        'file' => UploadedFile::fake()->create('v1.pdf', 10, 'application/pdf'),
    ]);
    $firstPath = AssignmentSubmission::sole()->file_path;

    $this->actingAs($this->student)->post(route('submissions.store', $this->assignment), [
        'file' => UploadedFile::fake()->create('v2.pdf', 10, 'application/pdf'),
    ]);

    expect(AssignmentSubmission::count())->toBe(1)
        ->and(AssignmentSubmission::sole()->file_name)->toBe('v2.pdf');
    Storage::disk('local')->assertMissing($firstPath);
});

it('keeps the previous file when only the text changes', function () {
    $this->actingAs($this->student)->post(route('submissions.store', $this->assignment), [
        'file' => UploadedFile::fake()->create('v1.pdf', 10, 'application/pdf'),
    ]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Tambahan'])
        ->assertSessionHasNoErrors();

    expect(AssignmentSubmission::sole())
        ->file_name->toBe('v1.pdf')
        ->text_content->toBe('Tambahan');
});

it('marks submissions after the deadline as late when allowed', function () {
    $this->assignment->update(['due_at' => now()->subHour(), 'allow_late' => true]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Maaf terlambat'])
        ->assertInertiaFlash('toast.message', 'Assignment submitted (late).');

    expect(AssignmentSubmission::sole()->is_late)->toBeTrue();
});

it('refuses submissions after the deadline when late work is not accepted', function () {
    $this->assignment->update(['due_at' => now()->subHour()]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Terlambat'])
        ->assertForbidden();
});

it('refuses resubmission once graded but allows it after a return', function () {
    $submission = AssignmentSubmission::factory()->for($this->assignment)->for($this->student)->graded()->create();

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Revisi'])
        ->assertForbidden();

    $submission->update(['status' => SubmissionStatus::Returned]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Revisi'])
        ->assertSessionHasNoErrors();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
});

it('accepts a returned revision after the deadline and keeps its original lateness', function () {
    $submission = AssignmentSubmission::factory()->for($this->assignment)->for($this->student)
        ->create(['status' => SubmissionStatus::Returned, 'is_late' => false]);
    $this->assignment->update(['due_at' => now()->subHour(), 'allow_late' => false]);

    $this->actingAs($this->student)
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Revision'])
        ->assertSessionHasNoErrors();

    expect($submission->fresh())
        ->status->toBe(SubmissionStatus::Submitted)
        ->is_late->toBeFalse();
});

it('forbids students that are not enrolled', function () {
    $this->actingAs(User::factory()->student()->create())
        ->post(route('submissions.store', $this->assignment), ['text_content' => 'Hello'])
        ->assertForbidden();
});
