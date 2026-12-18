<?php

namespace App\Http\Controllers\Student;

use App\Actions\Lms\MarkLessonComplete;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class LessonCompletionController extends Controller
{
    /**
     * Mark the lesson as completed by the current student.
     */
    public function store(Request $request, Lesson $lesson, MarkLessonComplete $markLessonComplete): RedirectResponse
    {
        Gate::authorize('complete', $lesson);

        $wasCompleted = $request->user()->enrollmentIn($lesson->course)?->status === EnrollmentStatus::Completed;
        $enrollment = $markLessonComplete->handle($request->user(), $lesson);

        $message = ! $wasCompleted && $enrollment?->status === EnrollmentStatus::Completed
            ? __('Congratulations! You have completed this course.')
            : __('Lesson marked as complete.');

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
