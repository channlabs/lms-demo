<?php

namespace App\Http\Resources;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Enrollment
 */
class EnrollmentResource extends JsonResource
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
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'progress_percent' => $this->progress_percent,
            'enrolled_at' => $this->enrolled_at->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'is_manual' => $this->enrolled_by !== null,
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'participant_id' => $this->user->participant_id,
                'batch' => $this->user->batch,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'avatar' => $this->user->avatar,
            ]),
            'course' => CatalogCourseResource::make($this->whenLoaded('course')),
        ];
    }
}
