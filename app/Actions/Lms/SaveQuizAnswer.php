<?php

namespace App\Actions\Lms;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;

class SaveQuizAnswer
{
    /**
     * Store the student's current answer to one question of the attempt.
     *
     * Option ids that do not belong to the question are discarded.
     *
     * @param  list<int>  $selectedOptionIds
     */
    public function handle(QuizAttempt $attempt, Question $question, array $selectedOptionIds = [], ?string $textAnswer = null): QuizAnswer
    {
        $isShortAnswer = $question->type === QuestionType::ShortAnswer;

        $validOptionIds = $isShortAnswer ? [] : array_values(array_intersect(
            $question->options->modelKeys(),
            array_map(intval(...), $selectedOptionIds),
        ));

        if (in_array($question->type, [QuestionType::SingleChoice, QuestionType::TrueFalse], true)) {
            $validOptionIds = array_slice($validOptionIds, 0, 1);
        }

        return $attempt->answers()->updateOrCreate(
            ['question_id' => $question->id],
            [
                'selected_option_ids' => $isShortAnswer ? null : $validOptionIds,
                'text_answer' => $isShortAnswer ? mb_substr(trim((string) $textAnswer), 0, 500) : null,
            ],
        );
    }
}
