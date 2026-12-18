<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\QuestionValidationRules;
use App\Concerns\ResolvesRouteModels;
use App\Models\Question;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateQuestionRequest extends FormRequest
{
    use QuestionValidationRules, ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->question()->quiz->lesson->course);
    }

    /**
     * Once students have answered, only the wording may change so existing grades stay valid.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->answerKeyIsLocked()) {
            return [
                'body' => ['required', 'string', 'max:2000'],
                'explanation' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return $this->questionRules();
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return $this->answerKeyIsLocked()
            ? []
            : [fn (Validator $validator) => $this->validateAnswerKey($validator)];
    }

    public function answerKeyIsLocked(): bool
    {
        return $this->question()->quiz->hasAttempts();
    }

    private function question(): Question
    {
        return $this->routeModel('question', Question::class);
    }
}
