<?php

use App\Enums\QuizAttemptStatus;
use App\Models\QuizAttempt;

it('grades attempts whose time ran out and leaves running ones alone', function () {
    $overdue = QuizAttempt::factory()->create(['expires_at' => now()->subMinutes(2)]);
    $withinGrace = QuizAttempt::factory()->create(['expires_at' => now()->subSeconds(10)]);
    $untimed = QuizAttempt::factory()->create(['expires_at' => null]);

    $this->artisan('quizzes:expire-attempts')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(QuizAttemptStatus::Expired)
        ->and($withinGrace->fresh()->status)->toBe(QuizAttemptStatus::InProgress)
        ->and($untimed->fresh()->status)->toBe(QuizAttemptStatus::InProgress);
});
