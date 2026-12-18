<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\ResolvesRouteModels;
use App\Enums\LessonType;
use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Lesson types instructors can create.
     *
     * @var list<LessonType>
     */
    public const array AVAILABLE_TYPES = [LessonType::Video, LessonType::Text, LessonType::File, LessonType::Quiz, LessonType::Assignment];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->routeModel('section', Section::class)->course);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(LessonType::class)->only(self::AVAILABLE_TYPES)],
        ];
    }
}
