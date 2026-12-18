<?php

namespace App\Http\Resources;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Question including the answer key — only for people managing the course.
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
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
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'body' => $this->body,
            'explanation' => $this->explanation,
            'points' => $this->points,
            'position' => $this->position,
            'options' => $this->whenLoaded('options', fn (): array => $this->options
                ->map(fn (QuestionOption $option): array => [
                    'id' => $option->id,
                    'body' => $option->body,
                    'is_correct' => $option->is_correct,
                ])
                ->all()),
        ];
    }
}
