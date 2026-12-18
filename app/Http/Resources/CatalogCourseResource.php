<?php

namespace App\Http\Resources;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Course as seen by prospective students: no enrollment code and no lesson content.
 *
 * @mixin Course
 */
class CatalogCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'description' => $this->whenHas('description'),
            'thumbnail_url' => $this->thumbnail_url,
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'language' => $this->language,
            'visibility' => $this->visibility->value,
            'is_sequential' => $this->is_sequential,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category
                ? ['name' => $this->category->name, 'slug' => $this->category->slug]
                : null),
            'instructor' => $this->whenLoaded('instructor', fn (): array => [
                'id' => $this->instructor->id,
                'name' => $this->instructor->name,
                'avatar' => $this->instructor->avatar,
                'bio' => $this->instructor->bio,
            ]),
            'lessons_count' => $this->whenCounted('lessons'),
            'students_count' => $this->whenCounted('enrollments'),
            'reviews_count' => $this->whenCounted('reviews'),
            'rating_average' => $this->whenAggregated('reviews', 'rating', 'avg', fn ($average): ?float => $average === null ? null : round((float) $average, 1)),
            'duration_minutes' => $this->whenAggregated('lessons', 'duration_minutes', 'sum', fn ($sum): int => (int) $sum),
            'curriculum' => $this->whenLoaded('sections', fn (): array => $this->sections
                ->map(fn (Section $section): array => [
                    'id' => $section->id,
                    'title' => $section->title,
                    'lessons' => $section->lessons->map(fn (Lesson $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'type' => $lesson->type->value,
                        'type_label' => $lesson->type->label(),
                        'duration_minutes' => $lesson->duration_minutes,
                        'is_preview' => $lesson->is_preview,
                    ])->all(),
                ])
                ->all()),
        ];
    }
}
