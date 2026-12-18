<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\CourseValidationRules;
use App\Concerns\NormalizesDateTimeInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    use CourseValidationRules, NormalizesDateTimeInput;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('course'));
    }

    /**
     * Read the schedule in the application timezone before validating.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeDateTimes(['starts_at', 'ends_at']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->courseRules(),
            'remove_thumbnail' => ['boolean'],
        ];
    }
}
