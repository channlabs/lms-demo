<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\GradeSubmission;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\GradeSubmissionRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubmissionController extends Controller
{
    /**
     * Display the submissions of an assignment.
     */
    public function index(Request $request, Assignment $assignment): Response
    {
        $course = $assignment->lesson->course;
        Gate::authorize('update', $course);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['submitted', 'graded', 'returned', 'late'])],
        ]);

        $submissions = $assignment->submissions()
            ->with('user')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas(
                'user',
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $status === 'late'
                ? $query->where('is_late', true)
                : $query->where('status', $status))
            ->orderByRaw('case when status = ? then 0 else 1 end', [SubmissionStatus::Submitted->value])
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (AssignmentSubmission $submission): array => SubmissionResource::make($submission)->resolve());

        return Inertia::render('instructor/assignments/submissions', [
            'assignment' => AssignmentResource::make($assignment),
            'lesson' => ['id' => $assignment->lesson->id, 'title' => $assignment->lesson->title],
            'course' => ['id' => $course->id, 'title' => $course->title],
            'submissions' => $submissions,
            'filters' => ['status' => $filters['status'] ?? null],
            'stats' => [
                'students' => $course->enrollments()->grantingAccess()->count(),
                'submitted' => $assignment->submissions()->count(),
                'ungraded' => $assignment->submissions()->where('status', SubmissionStatus::Submitted)->count(),
            ],
        ]);
    }

    /**
     * Grade the submission or return it for revision.
     */
    public function grade(GradeSubmissionRequest $request, AssignmentSubmission $submission, GradeSubmission $gradeSubmission): RedirectResponse
    {
        $score = $request->validated('score');

        $gradeSubmission->handle(
            $submission,
            $request->user(),
            $score === null ? null : (float) $score,
            $request->validated('feedback'),
            returnForRevision: $request->returnsForRevision(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->returnsForRevision()
            ? __('Assignment returned for revision.')
            : __('Grade saved.')]);

        return back();
    }
}
