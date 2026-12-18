<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\UpdateAssignmentRequest;
use App\Models\Assignment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AssignmentController extends Controller
{
    /**
     * Update the assignment settings.
     */
    public function update(UpdateAssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        $assignment->fill($request->safe()->except(['allowed_extensions', 'max_file_size_mb']));
        $assignment->allowed_extensions = $request->validated('allowed_extensions') ?: null;
        $assignment->max_file_size_kb = $request->integer('max_file_size_mb') * 1024;
        $assignment->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assignment settings saved.')]);

        return back();
    }
}
