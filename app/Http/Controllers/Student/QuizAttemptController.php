<?php

namespace App\Http\Controllers\Student;

use App\Actions\Lms\StartQuizAttempt;
use App\Actions\Lms\SubmitQuizAttempt;
use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuizAttemptRequest;
use App\Http\Resources\QuizAttemptResource;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QuizAttemptController extends Controller
{
    /**
     * Start a new attempt or resume the running one.
     */
    public function store(Request $request, Quiz $quiz, StartQuizAttempt $startQuizAttempt): RedirectResponse
    {
        Gate::authorize('attempt', $quiz);

        $attempt = $startQuizAttempt->handle($request->user(), $quiz);

        return to_route('quiz-attempts.show', $attempt);
    }

    /**
     * Show the running attempt, or its result once finished.
     */
    public function show(Request $request, QuizAttempt $attempt, SubmitQuizAttempt $submitQuizAttempt): Response
    {
        Gate::authorize('view', $attempt);

        if ($attempt->isInProgress() && $attempt->isPastDeadline()) {
            $attempt = $submitQuizAttempt->handle($attempt);
        }

        $quiz = $attempt->quiz->load('lesson.course');
        $questions = $this->questionsInAttemptOrder($attempt);
        $answers = $attempt->answers()->get()->keyBy('question_id');

        $context = [
            'attempt' => QuizAttemptResource::make($attempt),
            'course' => ['title' => $quiz->lesson->course->title, 'slug' => $quiz->lesson->course->slug],
            'lesson' => ['id' => $quiz->lesson->id, 'title' => $quiz->lesson->title],
        ];

        if ($attempt->isInProgress()) {
            return Inertia::render('learn/quiz-attempt', [
                ...$context,
                'quiz' => ['instructions' => $quiz->instructions, 'time_limit_minutes' => $quiz->time_limit_minutes],
                'serverNow' => now()->toIso8601String(),
                'questions' => $questions->map(fn (Question $question): array => [
                    'id' => $question->id,
                    'type' => $question->type->value,
                    'body' => $question->body,
                    'points' => $question->points,
                    'options' => $question->type === QuestionType::ShortAnswer ? [] : $question->options
                        ->map(fn (QuestionOption $option): array => ['id' => $option->id, 'body' => $option->body])
                        ->all(),
                ])->all(),
                'answers' => $answers->map(fn (QuizAnswer $answer): array => [
                    'selected_option_ids' => $answer->selected_option_ids ?? [],
                    'text_answer' => $answer->text_answer,
                ])->all(),
            ]);
        }

        $user = $request->user();
        $remainingAttempts = $quiz->max_attempts === null
            ? null
            : max(0, $quiz->max_attempts - $quiz->usedAttemptsBy($attempt->user));

        return Inertia::render('learn/quiz-result', [
            ...$context,
            'quiz' => [
                'id' => $quiz->id,
                'passing_score' => $quiz->passing_score,
                'show_answers' => $quiz->show_answers,
                'remaining_attempts' => $remainingAttempts,
            ],
            'canRetry' => $user->id === $attempt->user_id && $remainingAttempts !== 0 && $user->can('attempt', $quiz),
            'review' => $questions->map(function (Question $question) use ($answers, $quiz): array {
                $answer = $answers->get($question->id);

                return [
                    'id' => $question->id,
                    'type' => $question->type->value,
                    'body' => $question->body,
                    'points' => $question->points,
                    'points_awarded' => $answer?->points_awarded === null ? 0 : (float) $answer->points_awarded,
                    'is_correct' => (bool) $answer?->is_correct,
                    'selected_option_ids' => $answer->selected_option_ids ?? [],
                    'text_answer' => $answer?->text_answer,
                    'explanation' => $quiz->show_answers ? $question->explanation : null,
                    'options' => $question->options->map(fn (QuestionOption $option): array => [
                        'id' => $option->id,
                        'body' => $option->body,
                        'is_correct' => $quiz->show_answers ? $option->is_correct : null,
                    ])->all(),
                ];
            })->all(),
        ]);
    }

    /**
     * Submit the attempt for grading.
     */
    public function submit(SubmitQuizAttemptRequest $request, QuizAttempt $attempt, SubmitQuizAttempt $submitQuizAttempt): RedirectResponse
    {
        Gate::authorize('answer', $attempt);

        $attempt = $submitQuizAttempt->handle($attempt, $request->answers());

        Inertia::flash('toast', $attempt->is_passed
            ? ['type' => 'success', 'message' => __('Congratulations, you passed this quiz!')]
            : ['type' => 'info', 'message' => __('Quiz completed. Your score did not reach the passing grade.')]);

        return to_route('quiz-attempts.show', $attempt);
    }

    /**
     * @return Collection<int, Question>
     */
    private function questionsInAttemptOrder(QuizAttempt $attempt): Collection
    {
        $questions = Question::query()
            ->where('quiz_id', $attempt->quiz_id)
            ->whereIn('id', $attempt->question_ids)
            ->with('options')
            ->get()
            ->keyBy('id');

        return new Collection(array_values(array_filter(array_map(
            fn (int $id): ?Question => $questions->get($id),
            $attempt->question_ids,
        ))));
    }
}
