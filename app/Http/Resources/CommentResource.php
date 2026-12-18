<?php

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A discussion comment. Deleted comments that still have replies are sent as a placeholder without content.
 *
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isDeleted = $this->trashed();
        $user = $request->user();

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'body' => $isDeleted ? null : $this->body,
            'is_deleted' => $isDeleted,
            'is_pinned' => $this->is_pinned,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => $isDeleted ? null : [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar' => $this->user->avatar,
                'is_instructor' => $this->user->id === $this->lesson->course->instructor_id,
            ],
            'can_delete' => ! $isDeleted && (bool) $user?->can('delete', $this->resource),
            'can_pin' => ! $isDeleted && (bool) $user?->can('pin', $this->resource),
            'replies' => self::collection($this->whenLoaded('replies')),
        ];
    }
}
