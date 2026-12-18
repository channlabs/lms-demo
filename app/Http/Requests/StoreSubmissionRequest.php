<?php

namespace App\Http\Requests;

use App\Concerns\ResolvesRouteModels;
use App\Models\Assignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSubmissionRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->assignment());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $assignment = $this->assignment();

        return [
            'file' => $assignment->acceptsFile()
                ? ['nullable', 'file', 'extensions:'.implode(',', $assignment->acceptedExtensions()), 'max:'.$assignment->max_file_size_kb]
                : ['prohibited'],
            'text_content' => $assignment->acceptsText()
                ? ['nullable', 'string', 'max:50000']
                : ['prohibited'],
        ];
    }

    /**
     * Require some work: a file (new or previously uploaded) and/or text, depending on the assignment.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $assignment = $this->assignment();
            $hasFile = $this->hasFile('file') || $assignment->submissions()
                ->whereBelongsTo($this->user())
                ->whereNotNull('file_path')
                ->exists();
            $hasText = trim((string) $this->input('text_content')) !== '';

            $missing = match (true) {
                ! $assignment->acceptsText() => ! $hasFile ? 'file' : null,
                ! $assignment->acceptsFile() => ! $hasText ? 'text_content' : null,
                default => ! $hasFile && ! $hasText ? 'file' : null,
            };

            if ($missing) {
                $validator->errors()->add($missing, $missing === 'file' && $assignment->acceptsText()
                    ? 'Upload a file or write your answer.'
                    : ($missing === 'file' ? 'Upload your assignment file.' : 'Write your answer.'));
            }
        }];
    }

    private function assignment(): Assignment
    {
        return $this->routeModel('assignment', Assignment::class);
    }
}
