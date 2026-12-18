<?php

namespace App\Http\Resources;

use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Assignment
 */
class AssignmentResource extends JsonResource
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
            'lesson_id' => $this->lesson_id,
            'instructions' => $this->instructions,
            'due_at' => $this->due_at?->toIso8601String(),
            'due_at_iso' => $this->due_at?->toIso8601String(),
            'is_past_due' => $this->isPastDue(),
            'max_score' => $this->max_score,
            'submission_type' => $this->submission_type->value,
            'submission_type_label' => $this->submission_type->label(),
            'allowed_extensions' => $this->allowed_extensions,
            'accepted_extensions' => $this->acceptedExtensions(),
            'max_file_size_kb' => $this->max_file_size_kb,
            'allow_late' => $this->allow_late,
            'submissions_count' => $this->whenCounted('submissions'),
            'ungraded_count' => $this->whenHas('ungraded_count', fn ($value): int => (int) $value),
        ];
    }
}
