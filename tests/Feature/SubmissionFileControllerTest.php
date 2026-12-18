<?php

use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->submission = AssignmentSubmission::factory()->create([
        'file_name' => 'final report.pdf',
        'file_path' => UploadedFile::fake()->create('x.pdf')->store('assignment-submissions', 'local'),
    ]);
});

it('lets the author and the course instructor download the file', function (Closure $viewer) {
    $this->actingAs($viewer($this->submission))
        ->get(route('submissions.file', $this->submission))
        ->assertOk()
        ->assertDownload('final report.pdf');
})->with([
    'author' => fn (AssignmentSubmission $submission) => $submission->user,
    'instructor' => fn (AssignmentSubmission $submission) => $submission->assignment->lesson->course->instructor,
]);

it('forbids other students', function () {
    $this->actingAs(User::factory()->student()->create())
        ->get(route('submissions.file', $this->submission))
        ->assertForbidden();
});
