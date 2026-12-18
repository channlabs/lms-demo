<?php

namespace App\Models;

use App\Casts\SanitizedHtml;
use App\Enums\LessonType;
use App\Enums\VideoProvider;
use App\Jobs\RecalculateCourseProgressJob;
use Carbon\CarbonInterface;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $course_id
 * @property int $section_id
 * @property string $title
 * @property LessonType $type
 * @property string|null $content
 * @property VideoProvider|null $video_provider
 * @property string|null $video_url
 * @property string|null $video_path
 * @property-read string|null $video_embed_url
 * @property int|null $duration_minutes
 * @property bool $is_preview
 * @property int $position
 * @property CarbonInterface|null $available_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'title',
    'type',
    'content',
    'video_provider',
    'video_url',
    'video_path',
    'duration_minutes',
    'is_preview',
    'position',
])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'content' => SanitizedHtml::class,
            'video_provider' => VideoProvider::class,
            'duration_minutes' => 'integer',
            'is_preview' => 'boolean',
            'available_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Lesson $lesson): void {
            $lesson->attachments->each->delete();
            $lesson->assignment?->submissions->each->delete();

            if ($lesson->video_path) {
                Storage::disk('local')->delete($lesson->video_path);
            }
        });

        // Adding or removing lessons changes every student's completion percentage.
        static::created(fn (Lesson $lesson) => RecalculateCourseProgressJob::dispatch($lesson->course_id)->afterCommit());
        static::deleted(fn (Lesson $lesson) => RecalculateCourseProgressJob::dispatch($lesson->course_id)->afterCommit());
    }

    /**
     * Whether the release date (if any) has passed.
     */
    public function isAvailable(): bool
    {
        return $this->available_at === null || $this->available_at->isPast();
    }

    /**
     * Lessons that students finish by pressing "mark as complete"; quizzes and
     * assignments are completed by passing or submitting them instead.
     */
    public function isManuallyCompletable(): bool
    {
        return in_array($this->type, [LessonType::Video, LessonType::Text, LessonType::File], true);
    }

    /**
     * Turn a YouTube or Vimeo page URL into its embeddable player URL.
     */
    public static function embedUrlFor(VideoProvider $provider, string $url): ?string
    {
        return match ($provider) {
            VideoProvider::Youtube => preg_match(
                '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~',
                $url,
                $matches,
            ) ? "https://www.youtube-nocookie.com/embed/{$matches[1]}" : null,
            VideoProvider::Vimeo => preg_match(
                '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)~',
                $url,
                $matches,
            ) ? "https://player.vimeo.com/video/{$matches[1]}" : null,
            VideoProvider::Upload => null,
        };
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function videoEmbedUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->video_provider && $this->video_url
            ? static::embedUrlFor($this->video_provider, $this->video_url)
            : null);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return HasMany<LessonAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LessonAttachment::class);
    }

    /**
     * @return HasOne<Quiz, $this>
     */
    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    /**
     * @return HasOne<Assignment, $this>
     */
    public function assignment(): HasOne
    {
        return $this->hasOne(Assignment::class);
    }

    /**
     * @return HasMany<LessonCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
