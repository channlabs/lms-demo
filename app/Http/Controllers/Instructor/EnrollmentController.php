<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\EnrollStudent;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreEnrollmentRequest;
use App\Http\Resources\CourseResource;
use App\Http\Resources\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    /**
     * Display the students of the course.
     */
    public function index(Request $request, Course $course): Response
    {
        Gate::authorize('update', $course);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(EnrollmentStatus::class)],
            'candidate_search' => ['nullable', 'string', 'max:100'],
        ]);

        $enrollments = $course->enrollments()
            ->with('user')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas(
                'user',
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('participant_id', "%{$search}%"),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('enrolled_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Enrollment $enrollment): array => EnrollmentResource::make($enrollment)->resolve());

        return Inertia::render('instructor/courses/students', [
            'course' => CourseResource::make($course),
            'enrollments' => $enrollments,
            'filters' => ['status' => $filters['status'] ?? null],
            'statuses' => EnrollmentStatus::options(),
            'candidates' => Inertia::optional(fn (): array => $this->candidates($course, $filters['candidate_search'] ?? '')),
        ]);
    }

    /**
     * Enroll a student manually.
     */
    public function store(StoreEnrollmentRequest $request, Course $course, EnrollStudent $enrollStudent): RedirectResponse
    {
        $student = User::query()->findOrFail($request->integer('user_id'));

        $enrollStudent->handle($student, $course, enrolledBy: $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added to the course.', ['name' => $student->name])]);

        return back();
    }

    /**
     * Remove the student from the course while keeping their progress.
     */
    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('update', $enrollment->course);

        $enrollment->update(['status' => EnrollmentStatus::Dropped]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student removed from the course.')]);

        return back();
    }

    /**
     * Active students that can still be added to the course.
     *
     * @return list<array{id: int, participant_id: string|null, name: string, email: string|null}>
     */
    private function candidates(Course $course, string $search): array
    {
        return array_values(User::query()
            ->where('role', UserRole::Student)
            ->where('is_active', true)
            ->whereDoesntHave('enrollments', fn (Builder $query) => $query->whereBelongsTo($course)->grantingAccess())
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('participant_id', "%{$search}%"),
            ))
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'participant_id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'participant_id' => $user->participant_id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->all());
    }
}
