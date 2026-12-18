<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CoursePublicationController extends Controller
{
    /**
     * Publish the course so it appears in the catalog.
     */
    public function store(Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        if (! $course->hasPublishableCurriculum()) {
            throw ValidationException::withMessages([
                'publication' => __('Add at least one section and one lesson before publishing the course.'),
            ]);
        }

        $course->status = CourseStatus::Published;
        $course->published_at ??= now();
        $course->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course published.')]);

        return back();
    }

    /**
     * Return the course to draft, hiding it from the catalog.
     */
    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $course->status = CourseStatus::Draft;
        $course->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course reverted to draft.')]);

        return back();
    }
}
