<?php

namespace App\Http\Controllers\Student;

use App\Actions\Lms\SubmitAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Models\Assignment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SubmissionController extends Controller
{
    /**
     * Hand in or replace the student's work.
     */
    public function store(StoreSubmissionRequest $request, Assignment $assignment, SubmitAssignment $submitAssignment): RedirectResponse
    {
        $submission = $submitAssignment->handle(
            $request->user(),
            $assignment,
            $request->file('file'),
            $request->validated('text_content'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $submission->is_late
            ? __('Assignment submitted (late).')
            : __('Assignment submitted.')]);

        return back();
    }
}
