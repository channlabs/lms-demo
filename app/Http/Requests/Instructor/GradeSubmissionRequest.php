<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\ResolvesRouteModels;
use App\Models\AssignmentSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradeSubmissionRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('grade', $this->submission());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['grade', 'return'])],
            'score' => [
                'nullable',
                'required_if:action,grade',
                'numeric',
                'min:0',
                'max:'.$this->submission()->assignment->max_score,
            ],
            'feedback' => ['nullable', 'required_if:action,return', 'string', 'max:5000'],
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
            'score.required_if' => __('Enter a score to grade the assignment.'),
            'score.max' => __('The score may not be greater than :max.'),
            'feedback.required_if' => __('Write revision notes when returning the assignment.'),
        ];
    }

    public function returnsForRevision(): bool
    {
        return $this->input('action') === 'return';
    }

    private function submission(): AssignmentSubmission
    {
        return $this->routeModel('submission', AssignmentSubmission::class);
    }
}
