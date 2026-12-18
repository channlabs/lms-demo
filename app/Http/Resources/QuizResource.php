<?php

namespace App\Http\Resources;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Quiz as seen by its instructor, including the answer key.
 *
 * @mixin Quiz
 */
class QuizResource extends JsonResource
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
            'instructions' => $this->instructions,
            'time_limit_minutes' => $this->time_limit_minutes,
            'max_attempts' => $this->max_attempts,
            'passing_score' => $this->passing_score,
            'shuffle_questions' => $this->shuffle_questions,
            'show_answers' => $this->show_answers,
            'is_required' => $this->is_required,
            'has_attempts' => $this->whenHas('attempts_exists', fn ($value): bool => (bool) $value),
            'questions' => QuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
