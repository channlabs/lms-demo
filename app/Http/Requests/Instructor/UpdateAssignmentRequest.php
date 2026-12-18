<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\NormalizesDateTimeInput;
use App\Concerns\ResolvesRouteModels;
use App\Enums\SubmissionType;
use App\Models\Assignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentRequest extends FormRequest
{
    use NormalizesDateTimeInput, ResolvesRouteModels;

    /**
     * File types students may upload (always downloaded, never served inline).
     *
     * @var list<string>
     */
    public const array PERMITTED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md',
        'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv',
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'zip', 'rar', '7z',
        'mp3', 'mp4', 'webm',
        'py', 'java', 'c', 'cpp', 'js', 'ts', 'html', 'css', 'sql', 'json', 'ipynb',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->routeModel('assignment', Assignment::class)->lesson->course);
    }

    /**
     * Turn "pdf, .DOCX" into ["pdf", "docx"] and the due date into the application timezone before validating.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeDateTimes(['due_at']);

        $raw = $this->input('allowed_extensions');

        if (is_string($raw)) {
            $this->merge([
                'allowed_extensions' => collect(explode(',', $raw))
                    ->map(fn (string $extension): string => strtolower(ltrim(trim($extension), '.')))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instructions' => ['nullable', 'string', 'max:65000'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'submission_type' => ['required', Rule::enum(SubmissionType::class)],
            'allowed_extensions' => ['nullable', 'array', 'max:20'],
            'allowed_extensions.*' => ['string', Rule::in(self::PERMITTED_EXTENSIONS)],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:50'],
            'allow_late' => ['boolean'],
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
            'allowed_extensions.*.in' => __('The extension ":input" is not allowed.'),
        ];
    }
}
