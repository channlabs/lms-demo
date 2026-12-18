<?php

namespace App\Actions\Lms;

use App\Enums\QuestionType;
use App\Enums\QuizAttemptStatus;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

class SubmitQuizAttempt
{
    public function __construct(
        private SaveQuizAnswer $saveQuizAnswer,
        private MarkLessonComplete $markLessonComplete,
    ) {}

    /**
     * Save the final answers, grade the attempt and complete the quiz lesson when appropriate.
     *
     * Answers sent after the deadline are ignored and the attempt is marked as expired,
     * but the answers saved in time are still graded.
     *
     * @param  array<int|string, array{selected_option_ids?: list<int>|null, text_answer?: string|null}>  $answers  keyed by question id
     */
    public function handle(QuizAttempt $attempt, array $answers = []): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $answers): QuizAttempt {
            $attempt = QuizAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $attempt->isInProgress()) {
                return $attempt;
            }

            $questions = Question::query()
                ->whereIn('id', $attempt->question_ids)
                ->where('quiz_id', $attempt->quiz_id)
                ->with('options')
                ->get()
                ->keyBy('id');

            $isLate = $attempt->isPastDeadline();

            if (! $isLate) {
                foreach ($answers as $questionId => $answer) {
                    if ($question = $questions->get((int) $questionId)) {
                        $this->saveQuizAnswer->handle(
                            $attempt,
                            $question,
                            $answer['selected_option_ids'] ?? [],
                            $answer['text_answer'] ?? null,
                        );
                    }
                }
            }

            $savedAnswers = $attempt->answers()->get()->keyBy('question_id');
            $score = 0;
            $maxScore = 0;

            foreach ($questions as $question) {
                /** @var QuizAnswer $answer */
                $answer = $savedAnswers->get($question->id) ?? $attempt->answers()->make(['question_id' => $question->id]);
                $answer->is_correct = $this->isCorrect($question, $answer);
                $answer->points_awarded = (string) ($answer->is_correct ? $question->points : 0);
                $answer->save();

                $score += $answer->is_correct ? $question->points : 0;
                $maxScore += $question->points;
            }

            $quiz = $attempt->quiz;
            $percentage = $maxScore > 0 ? round($score / $maxScore * 100, 2) : 0.0;

            $attempt->forceFill([
                'status' => $isLate ? QuizAttemptStatus::Expired : QuizAttemptStatus::Submitted,
                'submitted_at' => now(),
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'is_passed' => $percentage >= $quiz->passing_score,
            ])->save();

            // Required quizzes count as done once passed; optional ones once submitted.
            if ($attempt->is_passed || ! $quiz->is_required) {
                $this->markLessonComplete->handle($attempt->user, $quiz->lesson);
            }

            return $attempt;
        });
    }

    private function isCorrect(Question $question, QuizAnswer $answer): bool
    {
        $correctIds = $question->options
            ->filter(fn (QuestionOption $option): bool => $option->is_correct)
            ->modelKeys();
        $selectedIds = $answer->selected_option_ids ?? [];
        sort($correctIds);
        sort($selectedIds);

        return match ($question->type) {
            QuestionType::SingleChoice, QuestionType::TrueFalse => count($selectedIds) === 1 && $selectedIds === $correctIds,
            QuestionType::MultipleChoice => $selectedIds !== [] && $selectedIds === $correctIds,
            QuestionType::ShortAnswer => $this->matchesShortAnswer($question, $answer->text_answer),
        };
    }

    private function matchesShortAnswer(Question $question, ?string $text): bool
    {
        $normalized = self::normalize((string) $text);

        return $normalized !== '' && $question->options
            ->contains(fn (QuestionOption $option): bool => self::normalize($option->body) === $normalized);
    }

    private static function normalize(string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
    }
}
