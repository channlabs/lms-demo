<?php

namespace App\Http\Controllers\Instructor;

use App\Concerns\StoresUploadedFiles;
use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreCourseRequest;
use App\Http\Requests\Instructor\UpdateCourseRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\CourseResource;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    use StoresUploadedFiles;

    /**
     * Display the courses taught by the current user, or every course to admins.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(CourseStatus::class)],
        ]);

        $isAdmin = $request->user()->isAdmin();

        $courses = Course::query()
            ->when(! $isAdmin, fn ($query) => $query->whereBelongsTo($request->user(), 'instructor'))
            ->with(['category', 'instructor'])
            ->withCount(['sections', 'lessons'])
            ->when($validated['search'] ?? null, fn ($query, string $search) => $query->whereLike('title', "%{$search}%"))
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Course $course): array => CourseResource::make($course)->resolve());

        return Inertia::render('instructor/courses/index', [
            'courses' => $courses,
            'filters' => ['status' => $validated['status'] ?? null],
            'statuses' => CourseStatus::options(),
            'scope' => $isAdmin ? 'platform' : 'own',
        ]);
    }

    /**
     * Show the form for creating a new course.
     */
    public function create(): Response
    {
        Gate::authorize('create', Course::class);

        return Inertia::render('instructor/courses/create', $this->formOptions());
    }

    /**
     * Store a newly created course as a draft.
     */
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = new Course($request->safe()->except('thumbnail'));
        $course->instructor()->associate($request->user());

        if ($request->hasFile('thumbnail')) {
            $course->thumbnail_path = $this->storeThumbnail($request->file('thumbnail'));
        }

        $course->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course created. Continue by building the curriculum.')]);

        return to_route('instructor.courses.curriculum.edit', $course);
    }

    /**
     * Show the form for editing the course settings.
     */
    public function edit(Course $course): Response
    {
        Gate::authorize('update', $course);

        return Inertia::render('instructor/courses/edit', [
            'course' => CourseResource::make($course->loadCount('lessons')),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the course settings.
     */
    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->fill($request->safe()->except(['thumbnail', 'remove_thumbnail']));

        if ($request->hasFile('thumbnail') || $request->boolean('remove_thumbnail')) {
            if ($course->thumbnail_path) {
                Storage::disk('public')->delete($course->thumbnail_path);
            }

            $course->thumbnail_path = $request->hasFile('thumbnail')
                ? $this->storeThumbnail($request->file('thumbnail'))
                : null;
        }

        $course->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course settings saved.')]);

        return to_route('instructor.courses.edit', $course);
    }

    /**
     * Move the course to the trash. Its content is kept so it can be restored.
     */
    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('delete', $course);

        $course->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course deleted.')]);

        return to_route('instructor.courses.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => CategoryResource::collection(Category::query()->orderBy('name')->get()),
            'levels' => CourseLevel::options(),
            'visibilities' => CourseVisibility::options(),
            'languages' => [
                ['value' => 'id', 'label' => 'Indonesian'],
                ['value' => 'en', 'label' => 'English'],
            ],
        ];
    }

    private function storeThumbnail(UploadedFile $file): string
    {
        return $this->storeUpload($file, 'course-thumbnails', 'public');
    }
}
