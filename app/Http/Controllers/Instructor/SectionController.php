<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreSectionRequest;
use App\Http\Requests\Instructor\UpdateSectionRequest;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SectionController extends Controller
{
    /**
     * Append a new section to the end of the course.
     */
    public function store(StoreSectionRequest $request, Course $course): RedirectResponse
    {
        $course->sections()->create([
            ...$request->validated(),
            'position' => (int) $course->sections()->max('position') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section added.')]);

        return back();
    }

    /**
     * Update the given section.
     */
    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $section->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section updated.')]);

        return back();
    }

    /**
     * Delete the section along with its lessons.
     */
    public function destroy(Section $section): RedirectResponse
    {
        Gate::authorize('update', $section->course);

        $section->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section deleted.')]);

        return back();
    }
}
