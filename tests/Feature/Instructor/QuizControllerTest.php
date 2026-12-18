<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->create();
    $this->quiz = Quiz::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course))->state(['type' => 'quiz']))
        ->create();
});

it('updates the quiz settings', function () {
    $this->actingAs($this->instructor)
        ->put(route('instructor.quizzes.update', $this->quiz), [
            'instructions' => 'Work carefully.',
            'time_limit_minutes' => 15,
            'max_attempts' => 3,
            'passing_score' => 80,
            'shuffle_questions' => '1',
            'show_answers' => '0',
            'is_required' => '0',
        ])
        ->assertSessionHasNoErrors();

    expect($this->quiz->fresh())
        ->time_limit_minutes->toBe(15)
        ->max_attempts->toBe(3)
        ->passing_score->toBe(80)
        ->shuffle_questions->toBeTrue()
        ->show_answers->toBeFalse()
        ->is_required->toBeFalse();
});

it('rejects a passing score above 100', function () {
    $this->actingAs($this->instructor)
        ->put(route('instructor.quizzes.update', $this->quiz), ['passing_score' => 120])
        ->assertSessionHasErrors('passing_score');
});

it('forbids instructors that do not own the course', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->put(route('instructor.quizzes.update', $this->quiz), ['passing_score' => 50])
        ->assertForbidden();
});
