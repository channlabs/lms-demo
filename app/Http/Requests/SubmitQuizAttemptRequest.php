<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitQuizAttemptRequest extends FormRequest
{
    /**
     * The controller authorizes against the attempt.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array', 'max:200'],
            'answers.*.selected_option_ids' => ['nullable', 'array', 'max:10'],
            'answers.*.selected_option_ids.*' => ['integer'],
            'answers.*.text_answer' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Final answers keyed by question id.
     *
     * @return array<int|string, array{selected_option_ids?: list<int>|null, text_answer?: string|null}>
     */
    public function answers(): array
    {
        /** @var array<int|string, array{selected_option_ids?: list<int>|null, text_answer?: string|null}> */
        return $this->validated('answers') ?? [];
    }
}
