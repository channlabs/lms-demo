<?php

namespace App\Actions\Lms;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

class SaveQuestion
{
    /**
     * Create or update a question; when options are given they replace the existing ones.
     *
     * @param  array{type?: string, body: string, explanation?: string|null, points?: int, options?: list<array{body: string, is_correct?: bool|string|int}>}  $data
     */
    public function handle(Quiz $quiz, array $data, ?Question $question = null): Question
    {
        return DB::transaction(function () use ($quiz, $data, $question): Question {
            $question ??= $quiz->questions()->make([
                'position' => (int) $quiz->questions()->max('position') + 1,
            ]);

            $question->fill(collect($data)->except('options')->all());
            $question->save();

            if (isset($data['options'])) {
                $acceptsAnyListedAnswer = $question->type === QuestionType::ShortAnswer;

                $question->options()->delete();

                foreach ($data['options'] as $index => $option) {
                    $question->options()->create([
                        'body' => trim($option['body']),
                        'is_correct' => $acceptsAnyListedAnswer || filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'position' => $index + 1,
                    ]);
                }
            }

            return $question->load('options');
        });
    }
}
