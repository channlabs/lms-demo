<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveQuizAnswerRequest extends FormRequest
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
            'question_id' => ['required', 'integer'],
            'selected_option_ids' => ['nullable', 'array', 'max:10'],
            'selected_option_ids.*' => ['integer'],
            'text_answer' => ['nullable', 'string', 'max:500'],
        ];
    }
}
