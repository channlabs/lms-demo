<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $course = Course::factory()->published()->create();
    $this->quiz = Quiz::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course))->state(['type' => 'quiz']))
        ->create();
    $this->question = Question::factory()->for($this->quiz)->withOptions(['A', 'B'], [0])->create();
    $this->student = User::factory()->student()->create();
    Enrollment::factory()->for($this->student)->for($course)->create();
    $this->attempt = QuizAttempt::factory()->for($this->quiz)->for($this->student)
        ->create(['question_ids' => [$this->question->id]]);
});

it('saves the answer and drops options of other questions', function () {
    $foreignOption = Question::factory()->withOptions(['X'], [0])->create()->options->first();

    $this->actingAs($this->student)
        ->patchJson(route('quiz-attempts.answers.update', $this->attempt), [
            'question_id' => $this->question->id,
            'selected_option_ids' => [$this->question->options[1]->id, $foreignOption->id],
        ])
        ->assertOk();

    expect($this->attempt->answers()->sole()->selected_option_ids)->toBe([$this->question->options[1]->id]);
});

it('overwrites the previous answer to the same question', function () {
    foreach ([0, 1] as $index) {
        $this->actingAs($this->student)->patchJson(route('quiz-attempts.answers.update', $this->attempt), [
            'question_id' => $this->question->id,
            'selected_option_ids' => [$this->question->options[$index]->id],
        ]);
    }

    expect($this->attempt->answers()->count())->toBe(1)
        ->and($this->attempt->answers()->sole()->selected_option_ids)->toBe([$this->question->options[1]->id]);
});

it('rejects questions that are not part of the attempt', function () {
    $this->actingAs($this->student)
        ->patchJson(route('quiz-attempts.answers.update', $this->attempt), [
            'question_id' => Question::factory()->for($this->quiz)->create()->id,
        ])
        ->assertUnprocessable();
});

it('returns 409 after the deadline', function () {
    $this->attempt->update(['expires_at' => now()->subMinutes(5)]);

    $this->actingAs($this->student)
        ->patchJson(route('quiz-attempts.answers.update', $this->attempt), [
            'question_id' => $this->question->id,
            'selected_option_ids' => [$this->question->options[0]->id],
        ])
        ->assertConflict();
});

it('forbids other students', function () {
    $this->actingAs(User::factory()->student()->create())
        ->patchJson(route('quiz-attempts.answers.update', $this->attempt), ['question_id' => $this->question->id])
        ->assertForbidden();
});
