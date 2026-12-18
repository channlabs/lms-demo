<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lesson
 */
class LessonResource extends JsonResource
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
            'section_id' => $this->section_id,
            'title' => $this->title,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'content' => $this->content,
            'video_provider' => $this->video_provider?->value,
            'video_url' => $this->video_url,
            'video_embed_url' => $this->video_embed_url,
            'has_video_file' => $this->video_path !== null,
            'video_stream_url' => $this->video_path !== null ? route('lesson-videos.show', $this->resource) : null,
            'duration_minutes' => $this->duration_minutes,
            'is_preview' => $this->is_preview,
            'position' => $this->position,
            'attachments' => LessonAttachmentResource::collection($this->whenLoaded('attachments')),
            'attachments_count' => $this->whenCounted('attachments'),
        ];
    }
}
