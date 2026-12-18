<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreAnnouncementRequest;
use App\Http\Requests\Instructor\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\CourseResource;
use App\Jobs\NotifyCourseStudents;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Display the announcements of the course.
     */
    public function index(Course $course): Response
    {
        Gate::authorize('update', $course);

        return Inertia::render('instructor/courses/announcements', [
            'course' => CourseResource::make($course),
            'announcements' => $course->announcements()
                ->with('author')
                ->pinnedFirst()
                ->paginate(10)
                ->through(fn (Announcement $announcement): array => AnnouncementResource::make($announcement)->resolve()),
        ]);
    }

    /**
     * Publish an announcement and notify the course's students.
     */
    public function store(StoreAnnouncementRequest $request, Course $course): RedirectResponse
    {
        $announcement = $course->announcements()->make($request->validated());
        $announcement->author()->associate($request->user());
        $announcement->save();

        NotifyCourseStudents::dispatch($announcement);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement published and sent to students.')]);

        return back();
    }

    /**
     * Update the announcement without notifying students again.
     */
    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement updated.')]);

        return back();
    }

    /**
     * Delete the announcement.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement->course);

        $announcement->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement deleted.')]);

        return back();
    }
}
