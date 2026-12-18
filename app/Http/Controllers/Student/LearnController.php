<?php

namespace App\Http\Controllers\Student;

use App\Enums\QuizAttemptStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\LessonResource;
use App\Http\Resources\QuizAttemptResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    /**
     * Resume the course at the last opened lesson, or the first lesson that is open.
     */
    public function show(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();
        $enrollment = $user->enrollmentIn($course);

        if (! $enrollment?->grantsAccess() && $user->cannot('update', $course)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Enroll in this course to start learning.')]);

            return to_route('catalog.show', $course);
        }

        $map = $course->progressMapFor($user);
        $openLessons = $map['lessons']->reject(fn (Lesson $lesson): bool => in_array($lesson->id, $map['locked'], true));

        $lesson = $openLessons->firstWhere('id', $enrollment?->last_lesson_id)
            ?? $openLessons->first(fn (Lesson $lesson): bool => ! in_array($lesson->id, $map['completed'], true))
            ?? $openLessons->first();

        if (! $lesson) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('This course has no lessons available yet.')]);

            return to_route('catalog.show', $course);
        }

        return to_route('learn.lesson', [$course, $lesson]);
    }

    /**
     * Show a lesson inside the course player.
     */
    public function lesson(Request $request, Course $course, Lesson $lesson): Response|RedirectResponse
    {
        $user = $request->user();

        // Share one course instance with every policy check below, so its progress map is built once.
        $lesson->setRelation('course', $course);
        $lesson->quiz?->setRelation('lesson', $lesson);
        $lesson->assignment?->setRelation('lesson', $lesson);

        $access = Gate::inspect('view', $lesson);

        if ($access->denied()) {
            abort_if($access->status() === 404, 404);

            Inertia::flash('toast', ['type' => 'error', 'message' => $access->message()]);

            return $access->code() === 'locked'
                ? to_route('learn.show', $course)
                : to_route('catalog.show', $course);
        }

        $enrollment = $user->enrollmentIn($course);

        if ($enrollment?->grantsAccess() && $enrollment->last_lesson_id !== $lesson->id) {
            $enrollment->update(['last_lesson_id' => $lesson->id]);
        }

        $map = $course->progressMapFor($user);
        $position = $map['lessons']->search(fn (Lesson $candidate): bool => $candidate->id === $lesson->id);

        return Inertia::render('learn/lesson', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
                'is_sequential' => $course->is_sequential,
            ],
            'outline' => $this->outline($course, $map),
            'lesson' => LessonResource::make($lesson->load('attachments')),
            'previousLesson' => $this->navigationItem($map, $position === false ? null : $position - 1),
            'nextLesson' => $this->navigationItem($map, $position === false ? null : $position + 1),
            'enrollment' => $enrollment?->grantsAccess() ? EnrollmentResource::make($enrollment) : null,
            'isCompleted' => in_array($lesson->id, $map['completed'], true),
            'canComplete' => $user->isStudent() && Gate::allows('complete', $lesson),
            'isPreviewMode' => ! $enrollment?->grantsAccess(),
            'quiz' => $lesson->quiz ? $this->quizSummary($lesson->quiz, $user) : null,
            'assignment' => $lesson->assignment ? $this->assignmentSummary($lesson->assignment, $user) : null,
            'commentsCount' => $lesson->comments()->count(),
            'canComment' => Gate::allows('create', [Comment::class, $lesson]),
            'discussion' => Inertia::scroll(fn () => $this->discussion($course, $lesson))->matchOn('data.id')->defer('discussion'),
            'announcements' => Inertia::defer(fn () => AnnouncementResource::collection(
                $course->announcements()->with('author')->pinnedFirst()->limit(20)->get(),
            ), 'announcements'),
        ]);
    }

    /**
     * Top-level comments of the lesson (pinned first, newest next) with their replies.
     * Deleted threads stay as placeholders while they still have replies.
     *
     * @return LengthAwarePaginator<int, array<mixed>>
     */
    private function discussion(Course $course, Lesson $lesson): LengthAwarePaginator
    {
        $lesson->setRelation('course', $course);

        return $lesson->comments()
            ->withTrashed()
            ->whereNull('parent_id')
            ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhereHas('replies'))
            ->with(['user', 'replies.user'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->latest('id')
            ->paginate(10, pageName: 'comments')
            ->through(function (Comment $comment) use ($lesson): array {
                $comment->setRelation('lesson', $lesson);
                $comment->replies->each->setRelation('lesson', $lesson);

                return CommentResource::make($comment)->resolve();
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentSummary(Assignment $assignment, User $user): array
    {
        $submission = $assignment->submissions()->whereBelongsTo($user)->first();
        $access = Gate::inspect('submit', $assignment);

        return [
            ...AssignmentResource::make($assignment)->resolve(),
            'submission' => $submission ? SubmissionResource::make($submission)->resolve() : null,
            'can_submit' => $access->allowed(),
            'submit_blocked_reason' => $access->denied() ? $access->message() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quizSummary(Quiz $quiz, User $user): array
    {
        $attempts = $quiz->attempts()->whereBelongsTo($user)->latest('attempt_number')->get();
        $usedAttempts = $attempts->where('status', '!=', QuizAttemptStatus::InProgress)->count();
        $remainingAttempts = $quiz->max_attempts === null ? null : max(0, $quiz->max_attempts - $usedAttempts);
        $inProgress = $attempts->firstWhere('status', QuizAttemptStatus::InProgress);

        return [
            'id' => $quiz->id,
            'instructions' => $quiz->instructions,
            'time_limit_minutes' => $quiz->time_limit_minutes,
            'max_attempts' => $quiz->max_attempts,
            'passing_score' => $quiz->passing_score,
            'is_required' => $quiz->is_required,
            'questions_count' => $quiz->questions()->count(),
            'attempts' => QuizAttemptResource::collection($attempts),
            'best_percentage' => $attempts->max(fn (QuizAttempt $attempt): ?float => $attempt->percentage === null ? null : (float) $attempt->percentage),
            'has_passed' => $attempts->contains('is_passed', true),
            'in_progress_attempt_id' => $inProgress?->id,
            'remaining_attempts' => $remainingAttempts,
            'can_attempt' => $user->can('attempt', $quiz) && ($inProgress !== null || $remainingAttempts !== 0),
        ];
    }

    /**
     * @param  array{lessons: Collection<int, Lesson>, completed: list<int>, locked: list<int>}  $map
     * @return list<array{id: int, title: string, lessons: list<array<string, mixed>>}>
     */
    private function outline(Course $course, array $map): array
    {
        $lessonsBySection = $map['lessons']->groupBy('section_id');

        return array_values($course->sections()->get(['id', 'title'])
            ->map(fn ($section): array => [
                'id' => $section->id,
                'title' => $section->title,
                'lessons' => array_values($lessonsBySection->get($section->id, collect())
                    ->map(fn (Lesson $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'type' => $lesson->type->value,
                        'duration_minutes' => $lesson->duration_minutes,
                        'is_preview' => $lesson->is_preview,
                        'is_completed' => in_array($lesson->id, $map['completed'], true),
                        'is_locked' => in_array($lesson->id, $map['locked'], true),
                    ])
                    ->all()),
            ])
            ->all());
    }

    /**
     * @param  array{lessons: Collection<int, Lesson>, completed: list<int>, locked: list<int>}  $map
     * @return array{id: int, title: string, is_locked: bool}|null
     */
    private function navigationItem(array $map, ?int $index): ?array
    {
        $lesson = $index === null || $index < 0 ? null : $map['lessons']->get($index);

        return $lesson ? [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'is_locked' => in_array($lesson->id, $map['locked'], true),
        ] : null;
    }
}
