<?php

namespace App\Actions\Lms;

use App\Enums\QuizAttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartQuizAttempt
{
    public function __construct(private SubmitQuizAttempt $submitQuizAttempt) {}

    /**
     * Resume the running attempt, or start a new one if attempts remain.
     *
     * @throws ValidationException
     */
    public function handle(User $student, Quiz $quiz): QuizAttempt
    {
        // Refusals are returned rather than thrown, so the auto-submit of an expired attempt is still committed.
        $result = DB::transaction(function () use ($student, $quiz): QuizAttempt|string {
            // Serialize starts per student, so a double click cannot create two attempts
            // with the same number or slip past max_attempts.
            User::query()->whereKey($student->id)->lockForUpdate()->first();

            $running = $quiz->attempts()
                ->whereBelongsTo($student)
                ->where('status', QuizAttemptStatus::InProgress)
                ->first();

            if ($running && ! $running->isPastDeadline()) {
                return $running;
            }

            if ($running) {
                $this->submitQuizAttempt->handle($running);
            }

            $questionIds = $quiz->questions()->pluck('id');

            if ($questionIds->isEmpty()) {
                return __('This quiz has no questions yet.');
            }

            if ($quiz->max_attempts !== null && $quiz->usedAttemptsBy($student) >= $quiz->max_attempts) {
                return __('You have no attempts left for this quiz.');
            }

            $attempt = new QuizAttempt([
                'attempt_number' => (int) $quiz->attempts()->whereBelongsTo($student)->max('attempt_number') + 1,
                'status' => QuizAttemptStatus::InProgress,
                'question_ids' => ($quiz->shuffle_questions ? $questionIds->shuffle() : $questionIds)->values()->all(),
                'started_at' => now(),
                'expires_at' => $quiz->time_limit_minutes ? now()->addMinutes($quiz->time_limit_minutes) : null,
            ]);
            $attempt->quiz()->associate($quiz);
            $attempt->user()->associate($student);
            $attempt->save();

            return $attempt;
        });

        if (is_string($result)) {
            throw ValidationException::withMessages(['quiz' => $result]);
        }

        return $result;
    }
}
