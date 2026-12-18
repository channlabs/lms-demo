<?php

namespace App\Actions\Lms;

use App\Enums\SubmissionStatus;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Notifications\AssignmentGraded;

class GradeSubmission
{
    /**
     * Record the grade, or return the work for revision so the student can resubmit.
     */
    public function handle(AssignmentSubmission $submission, User $grader, ?float $score, ?string $feedback, bool $returnForRevision = false): AssignmentSubmission
    {
        $submission->forceFill([
            'status' => $returnForRevision ? SubmissionStatus::Returned : SubmissionStatus::Graded,
            'score' => $score,
            'feedback' => $feedback,
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ])->save();

        $submission->user->notify(new AssignmentGraded($submission));

        return $submission;
    }
}
