<?php

namespace App\Http\Controllers\Student;

use App\Actions\Lms\SaveQuizAnswer;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveQuizAnswerRequest;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class QuizAnswerController extends Controller
{
    /**
     * Autosave the answer to one question while the attempt is running.
     */
    public function update(SaveQuizAnswerRequest $request, QuizAttempt $attempt, SaveQuizAnswer $saveQuizAnswer): JsonResponse
    {
        Gate::authorize('answer', $attempt);

        if ($attempt->isPastDeadline()) {
            return response()->json(['message' => __('Time is up for this attempt.')], Response::HTTP_CONFLICT);
        }

        $questionId = $request->integer('question_id');
        abort_unless(in_array($questionId, $attempt->question_ids, true), Response::HTTP_UNPROCESSABLE_ENTITY);

        $question = $attempt->quiz->questions()->with('options')->findOrFail($questionId);

        /** @var list<int> $selectedOptionIds */
        $selectedOptionIds = $request->validated('selected_option_ids') ?? [];

        // Take the same row lock as SubmitQuizAttempt, so an autosave that arrives during grading
        // waits and then sees the attempt is no longer running instead of overwriting a graded answer.
        $saved = DB::transaction(function () use ($attempt, $question, $selectedOptionIds, $request, $saveQuizAnswer): bool {
            $attempt = QuizAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $attempt->isInProgress()) {
                return false;
            }

            $saveQuizAnswer->handle($attempt, $question, $selectedOptionIds, $request->validated('text_answer'));

            return true;
        });

        if (! $saved) {
            return response()->json(['message' => __('This attempt has already been submitted.')], Response::HTTP_CONFLICT);
        }

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }
}
