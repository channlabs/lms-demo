<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\ReorderCurriculum;
use App\Enums\LessonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\ReorderCurriculumRequest;
use App\Http\Requests\Instructor\StoreLessonRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    /**
     * Show the curriculum editor.
     */
    public function edit(Course $course): Response
    {
        Gate::authorize('update', $course);

        $course->load(['sections.lessons' => fn ($query) => $query->withCount('attachments')]);

        return Inertia::render('instructor/courses/curriculum', [
            'course' => CourseResource::make($course),
            'lessonTypes' => array_map(
                fn (LessonType $type): array => ['value' => $type->value, 'label' => $type->label()],
                StoreLessonRequest::AVAILABLE_TYPES,
            ),
        ]);
    }

    /**
     * Save the order of sections and lessons.
     */
    public function update(ReorderCurriculumRequest $request, Course $course, ReorderCurriculum $reorderCurriculum): RedirectResponse
    {
        /** @var list<array{id: int, lessons: list<int>}> $sections */
        $sections = $request->validated('sections');

        $reorderCurriculum->handle($course, $sections);

        return back();
    }
}
