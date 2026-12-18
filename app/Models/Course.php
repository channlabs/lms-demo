<?php

namespace App\Models;

use App\Casts\SanitizedHtml;
use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use Carbon\CarbonInterface;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $instructor_id
 * @property int|null $category_id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $description
 * @property string|null $thumbnail_path
 * @property-read string|null $thumbnail_url
 * @property CourseLevel $level
 * @property string $language
 * @property CourseStatus $status
 * @property CourseVisibility $visibility
 * @property string $enroll_code
 * @property bool $is_sequential
 * @property int|null $max_students
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable([
    'category_id',
    'title',
    'summary',
    'description',
    'thumbnail_path',
    'level',
    'language',
    'visibility',
    'is_sequential',
    'max_students',
    'starts_at',
    'ends_at',
])]
#[Appends(['thumbnail_url'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Curriculum order already loaded for progress maps on this instance.
     *
     * @var Collection<int, Lesson>|null
     */
    private ?Collection $rememberedOrderedLessons = null;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'visibility' => 'public',
        'level' => 'beginner',
        'language' => 'id',
        'is_sequential' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'description' => SanitizedHtml::class,
            'level' => CourseLevel::class,
            'status' => CourseStatus::class,
            'visibility' => CourseVisibility::class,
            'is_sequential' => 'boolean',
            'max_students' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Course $course): void {
            $course->slug ??= static::uniqueSlug($course->title);
            $course->enroll_code ??= static::generateEnrollCode();
        });
    }

    /**
     * Build a slug from the title that no other course (including trashed ones) uses.
     */
    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'course';
        $slug = $base;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    /**
     * Generate an unused 8 character enrollment code without ambiguous characters.
     */
    public static function generateEnrollCode(): string
    {
        do {
            $code = collect(range(1, 8))
                ->map(fn (): string => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])
                ->implode('');
        } while (static::withTrashed()->where('enroll_code', $code)->exists());

        return $code;
    }

    /**
     * A course can be published once it has at least one section containing a lesson.
     */
    public function hasPublishableCurriculum(): bool
    {
        return $this->lessons()->exists();
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->thumbnail_path
            ? Storage::disk('public')->url($this->thumbnail_path)
            : null);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<Announcement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    /**
     * @return HasMany<CourseReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class);
    }

    /**
     * Only published, public courses are listed in the catalog.
     *
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function listedInCatalog(Builder $query): void
    {
        $query->where('status', CourseStatus::Published)
            ->where('visibility', CourseVisibility::Public);
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    /**
     * All lessons in curriculum order (section position, then lesson position).
     *
     * @return Collection<int, Lesson>
     */
    public function orderedLessons(): Collection
    {
        return $this->lessons()
            ->select('lessons.*')
            ->join('sections', 'sections.id', '=', 'lessons.section_id')
            ->orderBy('sections.position')
            ->orderBy('lessons.position')
            ->orderBy('lessons.id')
            ->get();
    }

    /**
     * Work out which lessons the user has completed and which are still locked for them.
     *
     * A lesson is locked while its release date lies in the future, or — in sequential courses —
     * while an earlier lesson is incomplete. Preview lessons are never locked by order.
     *
     * The curriculum order is remembered on this instance, since one page checks several policies that need it;
     * completions are always read fresh so the map follows the student's progress.
     *
     * @return array{lessons: Collection<int, Lesson>, completed: list<int>, locked: list<int>}
     */
    public function progressMapFor(User $user): array
    {
        $lessons = $this->rememberedOrderedLessons ??= $this->orderedLessons();

        /** @var list<int> $completed */
        $completed = $user->lessonCompletions()
            ->whereIn('lesson_id', $lessons->modelKeys())
            ->pluck('lesson_id')
            ->all();

        $locked = [];
        $blockedByEarlierLesson = false;

        foreach ($lessons as $lesson) {
            $lockedByOrder = $this->is_sequential && $blockedByEarlierLesson && ! $lesson->is_preview;

            if ($lockedByOrder || ! $lesson->isAvailable()) {
                $locked[] = $lesson->id;
            }

            if (! in_array($lesson->id, $completed, true)) {
                $blockedByEarlierLesson = true;
            }
        }

        return ['lessons' => $lessons, 'completed' => $completed, 'locked' => $locked];
    }

    /**
     * Whether the course has reached its optional student limit.
     */
    public function isFull(): bool
    {
        return $this->max_students !== null
            && $this->enrollments()->grantingAccess()->count() >= $this->max_students;
    }
}
