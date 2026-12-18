<?php

use App\Enums\EnrollmentStatus;
use App\Enums\QuizAttemptStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $this->lesson = Lesson::factory()->for(Section::factory()->for($this->course))->create(['type' => 'quiz']);
    $this->quiz = Quiz::factory()->for($this->lesson)->create(['passing_score' => 70]);

    $this->single = Question::factory()->for($this->quiz)->withOptions(['Correct', 'Wrong A', 'Wrong B'], [0])
        ->create(['type' => 'single_choice', 'position' => 1]);
    $this->multiple = Question::factory()->for($this->quiz)->withOptions(['Correct 1', 'Correct 2', 'Wrong'], [0, 1])
        ->create(['type' => 'multiple_choice', 'position' => 2]);
    $this->trueFalse = Question::factory()->for($this->quiz)->withOptions(['True', 'False'], [1])
        ->create(['type' => 'true_false', 'position' => 3]);
    $this->short = Question::factory()->for($this->quiz)->withOptions(['Paragraph', 'p'], [0, 1])
        ->create(['type' => 'short_answer', 'position' => 4]);

    $this->student = User::factory()->student()->create();
    $this->enrollment = Enrollment::factory()->for($this->student)->for($this->course)->create();
});

/**
 * @return array<int, array{selected_option_ids?: list<int>, text_answer?: string}>
 */
function quizAnswers(object $test, bool $allCorrect = true): array
{
    $optionIds = fn (Question $question, array $indexes): array => array_map(
        fn (int $index): int => $question->options[$index]->id,
        $indexes,
    );

    return [
        $test->single->id => ['selected_option_ids' => $optionIds($test->single, [$allCorrect ? 0 : 1])],
        $test->multiple->id => ['selected_option_ids' => $optionIds($test->multiple, $allCorrect ? [0, 1] : [0])],
        $test->trueFalse->id => ['selected_option_ids' => $optionIds($test->trueFalse, [$allCorrect ? 1 : 0])],
        $test->short->id => ['text_answer' => $allCorrect ? '  PARAGRAPH ' : 'sentence'],
    ];
}

describe('store', function () {
    it('starts an attempt with every question and a deadline', function () {
        $this->quiz->update(['time_limit_minutes' => 10]);

        $this->actingAs($this->student)->post(route('quiz-attempts.store', $this->quiz));

        $attempt = QuizAttempt::sole();

        expect($attempt)
            ->attempt_number->toBe(1)
            ->status->toBe(QuizAttemptStatus::InProgress)
            ->question_ids->toBe([$this->single->id, $this->multiple->id, $this->trueFalse->id, $this->short->id])
            ->and($attempt->expires_at->diffInMinutes($attempt->started_at, true))->toEqual(10);
    });

    it('resumes the running attempt instead of starting another', function () {
        $running = QuizAttempt::factory()->for($this->quiz)->for($this->student)->create();

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.store', $this->quiz))
            ->assertRedirect(route('quiz-attempts.show', $running));

        expect(QuizAttempt::count())->toBe(1);
    });

    it('refuses a new attempt when none are left', function () {
        $this->quiz->update(['max_attempts' => 1]);
        QuizAttempt::factory()->for($this->quiz)->for($this->student)->submitted(40, false)->create();

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.store', $this->quiz))
            ->assertSessionHasErrors(['quiz' => 'You have no attempts left for this quiz.']);
    });

    it('keeps grading an expired attempt even when no new attempt may start', function () {
        $this->quiz->update(['max_attempts' => 1]);
        $expired = QuizAttempt::factory()->for($this->quiz)->for($this->student)->create([
            'question_ids' => [$this->single->id],
            'started_at' => now()->subMinutes(20),
            'expires_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.store', $this->quiz))
            ->assertSessionHasErrors(['quiz' => 'You have no attempts left for this quiz.']);

        expect($expired->fresh()->status)->toBe(QuizAttemptStatus::Expired);
    });

    it('forbids students that are not enrolled', function () {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('quiz-attempts.store', $this->quiz))
            ->assertForbidden();
    });

    it('forbids locked quizzes in sequential courses', function () {
        $this->course->update(['is_sequential' => true]);
        $this->lesson->update(['position' => 2]);
        Lesson::factory()->for($this->lesson->section)->create(['position' => 1]);

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.store', $this->quiz))
            ->assertForbidden();
    });
});

describe('show', function () {
    it('does not reveal the answer key while the attempt is running', function () {
        $attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)
            ->create(['question_ids' => [$this->single->id, $this->short->id]]);

        $this->actingAs($this->student)
            ->get(route('quiz-attempts.show', $attempt))
            ->assertInertia(fn (Assert $page) => $page
                ->component('learn/quiz-attempt')
                ->has('questions', 2)
                ->has('questions.0.options', 3)
                ->missing('questions.0.options.0.is_correct')
                ->where('questions.1.options', []));
    });

    it('grades an attempt whose time ran out when it is opened', function () {
        $attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)->create([
            'question_ids' => [$this->single->id],
            'started_at' => now()->subMinutes(20),
            'expires_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($this->student)
            ->get(route('quiz-attempts.show', $attempt))
            ->assertInertia(fn (Assert $page) => $page
                ->component('learn/quiz-result')
                ->where('attempt.status', 'expired'));
    });

    it('hides the answer key in the result when the quiz says so', function () {
        $this->quiz->update(['show_answers' => false]);
        $attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)->submitted()
            ->create(['question_ids' => [$this->single->id]]);

        $this->actingAs($this->student)
            ->get(route('quiz-attempts.show', $attempt))
            ->assertInertia(fn (Assert $page) => $page
                ->where('review.0.options.0.is_correct', null)
                ->where('review.0.explanation', null));
    });

    it('forbids other students', function () {
        $attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)->create();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('quiz-attempts.show', $attempt))
            ->assertForbidden();
    });
});

describe('submit', function () {
    beforeEach(function () {
        $this->attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)->create([
            'question_ids' => [$this->single->id, $this->multiple->id, $this->trueFalse->id, $this->short->id],
        ]);
    });

    it('grades every question type and completes the lesson when passed', function () {
        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this)])
            ->assertRedirect(route('quiz-attempts.show', $this->attempt));

        expect($this->attempt->fresh())
            ->status->toBe(QuizAttemptStatus::Submitted)
            ->percentage->toEqual(100)
            ->is_passed->toBeTrue()
            ->and($this->student->lessonCompletions()->where('lesson_id', $this->lesson->id)->exists())->toBeTrue()
            ->and($this->enrollment->fresh()->status)->toBe(EnrollmentStatus::Completed);
    });

    it('marks wrong answers, including partially correct multiple choice', function () {
        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this, allCorrect: false)]);

        expect($this->attempt->fresh())
            ->score->toEqual(0)
            ->percentage->toEqual(0)
            ->is_passed->toBeFalse()
            ->and($this->attempt->answers()->where('is_correct', true)->count())->toBe(0);
    });

    it('keeps a required quiz incomplete until it is passed', function () {
        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this, allCorrect: false)]);

        expect($this->student->lessonCompletions()->exists())->toBeFalse()
            ->and($this->enrollment->fresh()->status)->toBe(EnrollmentStatus::Active);
    });

    it('completes an optional quiz once submitted, whatever the score', function () {
        $this->quiz->update(['is_required' => false]);

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this, allCorrect: false)]);

        expect($this->student->lessonCompletions()->where('lesson_id', $this->lesson->id)->exists())->toBeTrue();
    });

    it('ignores answers sent after the deadline but grades the saved ones', function () {
        $this->attempt->update(['expires_at' => now()->subMinutes(5)]);
        $this->attempt->answers()->create([
            'question_id' => $this->single->id,
            'selected_option_ids' => [$this->single->options[0]->id],
        ]);

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this)]);

        expect($this->attempt->fresh())
            ->status->toBe(QuizAttemptStatus::Expired)
            ->score->toEqual(1)
            ->percentage->toEqual(25);
    });

    it('forbids submitting twice', function () {
        $this->actingAs($this->student)->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this)]);

        $this->actingAs($this->student)
            ->post(route('quiz-attempts.submit', $this->attempt), ['answers' => quizAnswers($this, allCorrect: false)])
            ->assertForbidden();

        expect($this->attempt->fresh()->percentage)->toEqual(100);
    });
});
