<?php

namespace App\Http\Requests;

use App\Concerns\ResolvesRouteModels;
use App\Models\Comment;
use App\Models\Lesson;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', [Comment::class, $this->lesson()]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Replies may only answer a live top-level comment of the same lesson (threads are one level deep).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('comments', 'id')->where(fn (Builder $query) => $query
                    ->where('lesson_id', $this->lesson()->id)
                    ->whereNull('parent_id')
                    ->whereNull('deleted_at')),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.exists' => __('The comment you are replying to was not found.'),
        ];
    }

    public function lesson(): Lesson
    {
        return $this->routeModel('lesson', Lesson::class);
    }
}
