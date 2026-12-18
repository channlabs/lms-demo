<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GradingController extends Controller
{
    /**
     * List the assignments of the instructor's courses, or of every course to admins, those waiting for grading first.
     */
    public function index(Request $request): Response
    {
        $isAdmin = $request->user()->isAdmin();

        $assignments = Assignment::query()
            ->whereHas('lesson.course', fn (Builder $query) => $query->when(! $isAdmin, fn (Builder $query) => $query->where('instructor_id', $request->user()->id)))
            ->with('lesson.course:id,title,slug')
            ->withCount([
                'submissions',
                'submissions as ungraded_count' => fn (Builder $query) => $query->where('status', SubmissionStatus::Submitted),
            ])
            ->orderByDesc('ungraded_count')
            ->orderBy('due_at')
            ->get()
            ->map(fn (Assignment $assignment): array => [
                'id' => $assignment->id,
                'lesson_title' => $assignment->lesson->title,
                'course' => ['id' => $assignment->lesson->course->id, 'title' => $assignment->lesson->course->title],
                'due_at' => $assignment->due_at?->toIso8601String(),
                'max_score' => $assignment->max_score,
                'submissions_count' => (int) $assignment->getAttribute('submissions_count'),
                'ungraded_count' => (int) $assignment->getAttribute('ungraded_count'),
            ]);

        return Inertia::render('instructor/grading/index', [
            'assignments' => $assignments,
            'scope' => $isAdmin ? 'platform' : 'own',
        ]);
    }
}
