<?php

namespace App\Actions\Lms;

use App\Concerns\StoresUploadedFiles;
use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Notifications\NewSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SubmitAssignment
{
    use StoresUploadedFiles;

    public function __construct(private MarkLessonComplete $markLessonComplete) {}

    /**
     * Store or replace the student's work. A new file replaces the old one; without a new file
     * the previously uploaded file is kept.
     */
    public function handle(User $student, Assignment $assignment, ?UploadedFile $file, ?string $text): AssignmentSubmission
    {
        $submission = $assignment->submissions()->whereBelongsTo($student)->first()
            ?? $assignment->submissions()->make()->user()->associate($student);

        $previousFile = $submission->file_path;

        if ($file) {
            $submission->file_path = $this->storeUpload($file, 'assignment-submissions', 'local');
            $submission->file_name = $file->getClientOriginalName();
        }

        if ($assignment->acceptsText()) {
            $submission->text_content = $text !== null && trim($text) !== '' ? trim($text) : null;
        }

        // A revision the instructor asked for keeps the lateness of the original hand-in.
        if ($submission->status !== SubmissionStatus::Returned) {
            $submission->is_late = $assignment->isPastDue();
        }

        $submission->status = SubmissionStatus::Submitted;
        $submission->submitted_at = now();

        DB::transaction(function () use ($submission, $student, $assignment): void {
            $submission->save();
            $this->markLessonComplete->handle($student, $assignment->lesson);
        });

        if ($file && $previousFile) {
            Storage::disk('local')->delete($previousFile);
        }

        $assignment->lesson->course->instructor->notify(new NewSubmission($submission));

        return $submission;
    }
}
