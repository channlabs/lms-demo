<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\SaveQuestion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreQuestionRequest;
use App\Http\Requests\Instructor\UpdateQuestionRequest;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class QuestionController extends Controller
{
    /**
     * Add a question to the end of the quiz.
     */
    public function store(StoreQuestionRequest $request, Quiz $quiz, SaveQuestion $saveQuestion): RedirectResponse
    {
        if ($quiz->hasAttempts()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Questions cannot be added because students have already taken this quiz.')]);

            return back();
        }

        /** @var array{type: string, body: string, explanation?: string|null, points: int, options: list<array{body: string, is_correct?: bool}>} $data */
        $data = $request->validated();
        $saveQuestion->handle($quiz, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question added.')]);

        return back();
    }

    /**
     * Update the question (only its wording once the quiz has attempts).
     */
    public function update(UpdateQuestionRequest $request, Question $question, SaveQuestion $saveQuestion): RedirectResponse
    {
        /** @var array{type?: string, body: string, explanation?: string|null, points?: int, options?: list<array{body: string, is_correct?: bool}>} $data */
        $data = $request->validated();
        $saveQuestion->handle($question->quiz, $data, $question);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question updated.')]);

        return back();
    }

    /**
     * Delete the question unless students have already answered the quiz.
     */
    public function destroy(Question $question): RedirectResponse
    {
        Gate::authorize('update', $question->quiz->lesson->course);

        if ($question->quiz->hasAttempts()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Questions cannot be deleted because students have already taken this quiz.')]);

            return back();
        }

        $question->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question deleted.')]);

        return back();
    }
}
