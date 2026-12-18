<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseReviewRequest;
use App\Models\Course;
use App\Models\CourseReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CourseReviewController extends Controller
{
    /**
     * Save the student's review of the course, replacing an earlier one.
     */
    public function store(StoreCourseReviewRequest $request, Course $course): RedirectResponse
    {
        $review = $course->reviews()->whereBelongsTo($request->user())->firstOrNew();
        $review->user()->associate($request->user());
        $review->fill([
            'rating' => $request->integer('rating'),
            'body' => filled($request->validated('body')) ? trim($request->validated('body')) : null,
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you for your review.')]);

        return back();
    }

    /**
     * Delete the student's review.
     */
    public function destroy(CourseReview $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review deleted.')]);

        return back();
    }
}
