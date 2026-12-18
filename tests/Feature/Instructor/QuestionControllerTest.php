<?php

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->create();
    $lesson = Lesson::factory()->for(Section::factory()->for($course))->create(['type' => 'quiz']);
    $this->quiz = Quiz::factory()->for($lesson)->create();
});

function questionPayload(array $overrides = []): array
{
    return [
        'type' => 'single_choice',
        'body' => 'Which tag is used for a paragraph?',
        'explanation' => 'The <p> tag marks a paragraph.',
        'points' => 2,
        'options' => [
            ['body' => '<p>', 'is_correct' => true],
            ['body' => '<div>', 'is_correct' => false],
        ],
        ...$overrides,
    ];
}

describe('store', function () {
    it('adds a question with its options at the end of the quiz', function () {
        Question::factory()->for($this->quiz)->create(['position' => 4]);

        $this->actingAs($this->instructor)
            ->post(route('instructor.quizzes.questions.store', $this->quiz), questionPayload())
            ->assertSessionHasNoErrors();

        $question = $this->quiz->questions()->where('body', 'Which tag is used for a paragraph?')->sole();

        expect($question)
            ->type->toBe(QuestionType::SingleChoice)
            ->points->toBe(2)
            ->position->toBe(5)
            ->and($question->options->map->only('body', 'is_correct')->all())->toBe([
                ['body' => '<p>', 'is_correct' => true],
                ['body' => '<div>', 'is_correct' => false],
            ]);
    });

    it('validates the answer key for each question type', function (array $payload, string $message) {
        $this->actingAs($this->instructor)
            ->post(route('instructor.quizzes.questions.store', $this->quiz), questionPayload($payload))
            ->assertSessionHasErrors(['options' => $message]);
    })->with([
        'single choice with two correct options' => [
            ['options' => [['body' => 'A', 'is_correct' => true], ['body' => 'B', 'is_correct' => true]]],
            'Single choice questions need at least 2 options with exactly 1 correct answer.',
        ],
        'multiple choice without a correct option' => [
            ['type' => 'multiple_choice', 'options' => [['body' => 'A', 'is_correct' => false], ['body' => 'B', 'is_correct' => false]]],
            'Multiple choice questions need at least 2 options and at least 1 correct answer.',
        ],
        'true or false with three options' => [
            ['type' => 'true_false', 'options' => [['body' => 'True', 'is_correct' => true], ['body' => 'False', 'is_correct' => false], ['body' => 'Maybe', 'is_correct' => false]]],
            'True/false questions need exactly 2 options with exactly 1 correct answer.',
        ],
    ]);

    it('accepts every listed short answer as correct', function () {
        $this->actingAs($this->instructor)->post(route('instructor.quizzes.questions.store', $this->quiz), questionPayload([
            'type' => 'short_answer',
            'options' => [['body' => 'paragraph'], ['body' => 'p']],
        ]));

        expect($this->quiz->questions()->sole()->options->pluck('is_correct')->all())->toBe([true, true]);
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('instructor.quizzes.questions.store', $this->quiz), questionPayload())
            ->assertForbidden();
    });
});

describe('update', function () {
    it('replaces the options', function () {
        $question = Question::factory()->for($this->quiz)->withOptions(['Lama A', 'Lama B'], [0])->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.questions.update', $question), questionPayload())
            ->assertSessionHasNoErrors();

        expect($question->fresh()->options->pluck('body')->all())->toBe(['<p>', '<div>']);
    });
});

describe('once students have attempted the quiz', function () {
    beforeEach(function () {
        $this->question = Question::factory()->for($this->quiz)->withOptions(['A', 'B'], [0])->create(['points' => 1]);
        QuizAttempt::factory()->for($this->quiz)->create();
    });

    it('only updates the wording of a question', function () {
        $this->actingAs($this->instructor)
            ->put(route('instructor.questions.update', $this->question), questionPayload(['body' => 'New text']))
            ->assertSessionHasNoErrors();

        $question = $this->question->fresh();

        expect($question)
            ->body->toBe('New text')
            ->explanation->toBe('The <p> tag marks a paragraph.')
            ->points->toBe(1)
            ->and($question->options->pluck('body')->all())->toBe(['A', 'B']);
    });

    it('refuses to add or delete questions', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.quizzes.questions.store', $this->quiz), questionPayload())
            ->assertInertiaFlash('toast.type', 'error');

        $this->actingAs($this->instructor)
            ->delete(route('instructor.questions.destroy', $this->question))
            ->assertInertiaFlash('toast.type', 'error');

        expect($this->quiz->questions()->count())->toBe(1);
    });
});
