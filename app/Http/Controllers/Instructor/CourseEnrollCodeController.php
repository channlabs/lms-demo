<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CourseEnrollCodeController extends Controller
{
    /**
     * Replace the enrollment code, invalidating the previous one.
     */
    public function update(Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $course->enroll_code = Course::generateEnrollCode();
        $course->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('New enrollment code generated.')]);

        return back();
    }
}
