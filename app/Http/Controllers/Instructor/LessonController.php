<?php

namespace App\Http\Controllers\Instructor;

use App\Concerns\StoresUploadedFiles;
use App\Enums\LessonType;
use App\Enums\QuestionType;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Enums\VideoProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreLessonRequest;
use App\Http\Requests\Instructor\UpdateLessonRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\LessonResource;
use App\Http\Resources\QuizResource;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    use StoresUploadedFiles;

    /**
     * Append a new lesson to the section and open its editor.
     */
    public function store(StoreLessonRequest $request, Section $section): RedirectResponse
    {
        $lesson = new Lesson([
            ...$request->validated(),
            'position' => (int) $section->lessons()->max('position') + 1,
        ]);
        $lesson->course()->associate($section->course_id);
        $section->lessons()->save($lesson);

        match ($lesson->type) {
            LessonType::Quiz => $lesson->quiz()->create(),
            LessonType::Assignment => $lesson->assignment()->create(),
            default => null,
        };

        return to_route('instructor.lessons.edit', $lesson);
    }

    /**
     * Show the lesson editor.
     */
    public function edit(Lesson $lesson): Response
    {
        Gate::authorize('update', $lesson->course);

        $lesson->load(['course', 'section', 'attachments', 'quiz.questions.options']);
        $quiz = $lesson->quiz?->loadExists('attempts');
        $assignment = $lesson->assignment?->loadCount([
            'submissions',
            'submissions as ungraded_count' => fn ($query) => $query->where('status', SubmissionStatus::Submitted),
        ]);

        return Inertia::render('instructor/lessons/edit', [
            'lesson' => LessonResource::make($lesson),
            'course' => ['id' => $lesson->course->id, 'title' => $lesson->course->title],
            'section' => ['id' => $lesson->section->id, 'title' => $lesson->section->title],
            'videoProviders' => VideoProvider::options(),
            'quiz' => $quiz ? QuizResource::make($quiz) : null,
            'questionTypes' => QuestionType::options(),
            'assignment' => $assignment ? AssignmentResource::make($assignment) : null,
            'submissionTypes' => SubmissionType::options(),
        ]);
    }

    /**
     * Update the lesson content.
     */
    public function update(UpdateLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $lesson->fill($request->safe()->except('video_file'));

        if ($lesson->type === LessonType::Video) {
            $this->syncVideo($request, $lesson);
        }

        $lesson->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lesson saved.')]);

        return to_route('instructor.lessons.edit', $lesson);
    }

    /**
     * Delete the lesson and its files.
     */
    public function destroy(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('update', $lesson->course);

        $lesson->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lesson deleted.')]);

        return to_route('instructor.courses.curriculum.edit', $lesson->course_id);
    }

    /**
     * Keep exactly one video source: an uploaded file or an external URL.
     */
    private function syncVideo(UpdateLessonRequest $request, Lesson $lesson): void
    {
        $replacesStoredFile = $lesson->video_provider !== VideoProvider::Upload || $request->hasFile('video_file');

        if ($lesson->video_path && $replacesStoredFile) {
            Storage::disk('local')->delete($lesson->video_path);
            $lesson->video_path = null;
        }

        if ($lesson->video_provider === VideoProvider::Upload) {
            $lesson->video_url = null;

            if ($request->hasFile('video_file')) {
                $lesson->video_path = $this->storeUpload($request->file('video_file'), 'lesson-videos', 'local');
            }
        }
    }
}
