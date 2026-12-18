<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\ResolvesRouteModels;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderCurriculumRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->course());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sections' => ['required', 'array'],
            'sections.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(Section::class, 'id')->where('course_id', $this->course()->id),
            ],
            'sections.*.lessons' => ['present', 'array'],
            'sections.*.lessons.*' => [
                'integer',
                'distinct',
                Rule::exists(Lesson::class, 'id')->where('course_id', $this->course()->id),
            ],
        ];
    }

    private function course(): Course
    {
        return $this->routeModel('course', Course::class);
    }
}
