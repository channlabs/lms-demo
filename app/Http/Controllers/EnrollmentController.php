<?php

namespace App\Http\Controllers;

use App\Actions\Lms\EnrollStudent;
use App\Enums\CourseVisibility;
use App\Http\Requests\EnrollByCodeRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    /**
     * Self-enroll the student in a public course.
     */
    public function store(Request $request, Course $course, EnrollStudent $enrollStudent): RedirectResponse
    {
        abort_if($course->visibility === CourseVisibility::Private, 403, __('Private courses can only be joined with an enrollment code.'));

        $enrollStudent->handle($request->user(), $course);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You are enrolled in this course. Happy learning!')]);

        return to_route('catalog.show', $course);
    }

    /**
     * Enroll the student in the course that owns the given code.
     */
    public function storeByCode(EnrollByCodeRequest $request, EnrollStudent $enrollStudent): RedirectResponse
    {
        $course = Course::query()
            ->where('enroll_code', $request->validated('code'))
            ->first();

        if (! $course?->isPublished()) {
            throw ValidationException::withMessages([
                'code' => __('Enrollment code not found.'),
            ]);
        }

        $enrollStudent->handle($request->user(), $course);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You are enrolled in :course.', ['course' => $course->title])]);

        return to_route('catalog.show', $course);
    }
}
