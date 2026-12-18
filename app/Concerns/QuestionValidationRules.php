<?php

namespace App\Concerns;

use App\Enums\QuestionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait QuestionValidationRules
{
    /**
     * Get the validation rules used to validate a question and its options.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function questionRules(): array
    {
        return [
            'type' => ['required', Rule::enum(QuestionType::class)],
            'body' => ['required', 'string', 'max:2000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'options' => ['required', 'array', 'min:1', 'max:10'],
            'options.*.body' => ['required', 'string', 'max:500'],
            'options.*.is_correct' => ['boolean'],
        ];
    }

    /**
     * Check the option count and answer key required by each question type.
     */
    protected function validateAnswerKey(Validator $validator): void
    {
        $type = QuestionType::tryFrom((string) $this->input('type'));
        $options = $this->input('options');

        if ($type === null || ! is_array($options) || $validator->errors()->has('options*')) {
            return;
        }

        $count = count($options);
        $correct = collect($options)->filter(fn ($option): bool => filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN))->count();

        $message = match ($type) {
            QuestionType::SingleChoice => $count < 2 || $correct !== 1
                ? 'Single choice questions need at least 2 options with exactly 1 correct answer.' : null,
            QuestionType::MultipleChoice => $count < 2 || $correct < 1
                ? 'Multiple choice questions need at least 2 options and at least 1 correct answer.' : null,
            QuestionType::TrueFalse => $count !== 2 || $correct !== 1
                ? 'True/false questions need exactly 2 options with exactly 1 correct answer.' : null,
            QuestionType::ShortAnswer => null,
        };

        if ($message) {
            $validator->errors()->add('options', $message);
        }
    }
}
