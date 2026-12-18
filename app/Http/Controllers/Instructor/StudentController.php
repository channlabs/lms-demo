<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    /**
     * List the students with their progress.
     *
     * Admins see every student; instructors only the students enrolled in the courses they teach,
     * with the counts limited to those courses.
     */
    public function index(Request $request): Response
    {
        $courseIds = $this->visibleCourseIds($request->user());

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'course' => ['nullable', 'integer', Rule::in($courseIds->all())],
            'batch' => ['nullable', 'integer'],
        ]);

        $courseId = isset($filters['course']) ? (int) $filters['course'] : null;
        $batchFilter = isset($filters['batch']) ? (int) $filters['batch'] : null;

        $enrollments = fn (Builder $query) => $query
            ->whereIn('course_id', $courseId !== null ? [$courseId] : $courseIds)
            ->grantingAccess();

        $students = User::query()
            ->where('role', UserRole::Student)
            ->when(
                ! $request->user()->isAdmin() || $courseId !== null,
                fn (Builder $query) => $query->whereHas('enrollments', $enrollments),
            )
            ->when($batchFilter !== null, fn (Builder $query) => $query->where('batch', $batchFilter))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('participant_id', "%{$search}%"),
            ))
            ->withCount([
                'enrollments as courses_count' => $enrollments,
                'enrollments as completed_count' => fn (Builder $query) => $enrollments($query)->where('status', EnrollmentStatus::Completed),
            ])
            ->withAvg(['enrollments as average_progress' => $enrollments], 'progress_percent')
            ->withMax(['enrollments as last_activity_at' => $enrollments], 'updated_at')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $student): array => [
                'id' => $student->id,
                'participant_id' => $student->participant_id,
                'batch' => $student->batch,
                'name' => $student->name,
                'email' => $student->email,
                'avatar' => $student->avatar,
                'is_active' => $student->is_active,
                'courses_count' => (int) $student->getAttribute('courses_count'),
                'completed_count' => (int) $student->getAttribute('completed_count'),
                'average_progress' => $student->getAttribute('average_progress') !== null
                    ? (int) round((float) $student->getAttribute('average_progress'))
                    : null,
                'last_activity_at' => $student->getAttribute('last_activity_at') !== null
                    ? Date::parse($student->getAttribute('last_activity_at'))->toIso8601String()
                    : null,
            ]);

        $availableBatches = User::query()
            ->whereNotNull('batch')
            ->distinct()
            ->orderBy('batch')
            ->pluck('batch')
            ->map(fn (int $b): array => [
                'value' => (string) $b,
                'label' => 'Batch '.str_pad((string) $b, 2, '0', STR_PAD_LEFT),
            ])
            ->all();

        return Inertia::render('instructor/students/index', [
            'students' => $students,
            'filters' => [
                'course' => $courseId !== null ? (string) $courseId : null,
                'batch' => $batchFilter !== null ? (string) $batchFilter : null,
            ],
            'batches' => $availableBatches,
            'courses' => Course::query()
                ->whereIn('id', $courseIds)
                ->orderBy('title')
                ->get(['id', 'title'])
                ->map(fn (Course $course): array => ['value' => (string) $course->id, 'label' => $course->title]),
            'scope' => $request->user()->isAdmin() ? 'platform' : 'own',
            'bulk_created' => $request->session()->get('bulk_created'),
        ]);
    }

    /**
     * Display the progress of a student in every course the viewer can see.
     *
     * Instructors get a 404 for students who are not enrolled in one of their courses.
     */
    public function show(Request $request, User $student): Response
    {
        abort_unless($student->isStudent(), 404);

        $courseIds = $this->visibleCourseIds($request->user());

        $enrollments = $student->enrollments()
            ->whereIn('course_id', $courseIds)
            ->with(['course' => fn ($query) => $query->select(['id', 'title', 'slug'])->withCount('lessons'), 'lastLesson:id,title'])
            ->latest('enrolled_at')
            ->get();

        abort_if(! $request->user()->isAdmin() && $enrollments->isEmpty(), 404);

        $completedLessons = LessonCompletion::query()
            ->where('user_id', $student->id)
            ->whereHas('lesson', fn (Builder $query) => $query->whereIn('course_id', $courseIds))
            ->count();

        $accessible = $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->grantsAccess());

        return Inertia::render('instructor/students/show', [
            'student' => [
                'id' => $student->id,
                'participant_id' => $student->participant_id,
                'batch' => $student->batch,
                'name' => $student->name,
                'email' => $student->email,
                'avatar' => $student->avatar,
                'is_active' => $student->is_active,
                'joined_at' => $student->created_at?->toIso8601String(),
            ],
            'stats' => [
                'courses' => $accessible->count(),
                'completed' => $accessible->where('status', EnrollmentStatus::Completed)->count(),
                'average_progress' => $accessible->isEmpty() ? null : (int) round($accessible->avg('progress_percent')),
                'lessons_completed' => $completedLessons,
            ],
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id,
                'status' => $enrollment->status->value,
                'status_label' => $enrollment->status->label(),
                'progress_percent' => $enrollment->progress_percent,
                'enrolled_at' => $enrollment->enrolled_at->toIso8601String(),
                'completed_at' => $enrollment->completed_at?->toIso8601String(),
                'last_activity_at' => $enrollment->updated_at?->toIso8601String(),
                'last_lesson_title' => $enrollment->lastLesson?->title,
                'course' => [
                    'id' => $enrollment->course->id,
                    'title' => $enrollment->course->title,
                    'slug' => $enrollment->course->slug,
                    'lessons_count' => (int) $enrollment->course->getAttribute('lessons_count'),
                ],
            ]),
        ]);
    }

    /**
     * The courses whose students the user may see: all of them for admins, the ones they teach otherwise.
     *
     * @return Collection<int, int>
     */
    private function visibleCourseIds(User $user): Collection
    {
        return Course::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('instructor_id', $user->id))
            ->pluck('id');
    }
}
