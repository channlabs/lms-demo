<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Course as seen by the people managing it (includes the enrollment code).
 *
 * @mixin Course
 */
class CourseResource extends JsonResource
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
            'description' => $this->description,
            'thumbnail_url' => $this->thumbnail_url,
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'language' => $this->language,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'visibility' => $this->visibility->value,
            'visibility_label' => $this->visibility->label(),
            'enroll_code' => $this->enroll_code,
            'is_sequential' => $this->is_sequential,
            'max_students' => $this->max_students,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn (): ?CategoryResource => $this->category
                ? CategoryResource::make($this->category)
                : null),
            'instructor' => $this->whenLoaded('instructor', fn (): array => [
                'id' => $this->instructor->id,
                'name' => $this->instructor->name,
            ]),
            'sections' => SectionResource::collection($this->whenLoaded('sections')),
            'sections_count' => $this->whenCounted('sections'),
            'lessons_count' => $this->whenCounted('lessons'),
        ];
    }
}
