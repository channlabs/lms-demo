<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Http\Resources\CatalogCourseResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\CourseReviewResource;
use App\Http\Resources\EnrollmentResource;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    /**
     * Display the published public courses.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', Rule::enum(CourseLevel::class)],
        ]);

        $courses = Course::query()
            ->listedInCatalog()
            ->select(['id', 'instructor_id', 'category_id', 'title', 'slug', 'summary', 'thumbnail_path', 'level', 'language', 'visibility', 'is_sequential', 'starts_at', 'ends_at', 'published_at'])
            ->with(['category', 'instructor'])
            ->tap(fn (Builder $query) => $this->withCatalogAggregates($query))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('title', "%{$search}%")->orWhereLike('summary', "%{$search}%"),
            ))
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query->whereRelation('category', 'slug', $slug))
            ->when($filters['level'] ?? null, fn (Builder $query, string $level) => $query->where('level', $level))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Course $course): array => CatalogCourseResource::make($course)->resolve());

        return Inertia::render('catalog/index', [
            'courses' => Inertia::scroll($courses),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'category' => $filters['category'] ?? null,
                'level' => $filters['level'] ?? null,
            ],
            'categories' => CategoryResource::collection(Category::query()->orderBy('name')->get()),
            'levels' => CourseLevel::options(),
        ]);
    }

    /**
     * Display the course landing page with its curriculum outline.
     */
    public function show(Request $request, Course $course): Response
    {
        $user = $request->user();
        $canManage = $user?->can('update', $course) ?? false;

        abort_unless($course->isPublished() || $canManage, 404);

        $course->load(['category', 'instructor', 'sections.lessons']);
        $course->loadCount(['lessons', 'reviews', 'enrollments' => fn ($query) => $query->grantingAccess()])
            ->loadSum('lessons', 'duration_minutes')
            ->loadAvg('reviews', 'rating');

        $enrollment = $user?->enrollmentIn($course);

        return Inertia::render('catalog/show', [
            'course' => CatalogCourseResource::make($course),
            'enrollment' => $enrollment?->grantsAccess() ? EnrollmentResource::make($enrollment) : null,
            'canEnroll' => $user === null || $user->isStudent(),
            'canManage' => $canManage,
            'reviews' => Inertia::defer(fn () => CourseReviewResource::collection(
                $course->reviews()->with('user')->latest()->latest('id')->limit(20)->get(),
            )),
            'myReview' => ($myReview = $user ? $course->reviews()->whereBelongsTo($user)->first() : null)
                ? CourseReviewResource::make($myReview)
                : null,
            'reviewEligibility' => $this->reviewEligibility($user, $course),
        ]);
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    private function withCatalogAggregates(Builder $query): Builder
    {
        return $query
            ->withCount(['lessons', 'reviews', 'enrollments' => fn ($query) => $query->grantingAccess()])
            ->withSum('lessons', 'duration_minutes')
            ->withAvg('reviews', 'rating');
    }

    /**
     * Whether the visitor may review the course and, if not, why (only shown to students).
     *
     * @return array{allowed: bool, reason: string|null}|null
     */
    private function reviewEligibility(?User $user, Course $course): ?array
    {
        if (! $user?->isStudent()) {
            return null;
        }

        $access = Gate::forUser($user)->inspect('create', [CourseReview::class, $course]);

        return ['allowed' => $access->allowed(), 'reason' => $access->denied() ? $access->message() : null];
    }
}
