<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionFileController extends Controller
{
    /**
     * Download the file of a submission for its author and the people grading it.
     */
    public function __invoke(AssignmentSubmission $submission): StreamedResponse
    {
        Gate::authorize('view', $submission);

        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }
}
