<?php

namespace Database\Factories;

use App\Enums\QuizAttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'user_id' => User::factory()->student(),
            'attempt_number' => 1,
            'status' => QuizAttemptStatus::InProgress,
            'question_ids' => [],
            'started_at' => now(),
            'expires_at' => null,
        ];
    }

    /**
     * Indicate that the attempt was submitted with the given result.
     */
    public function submitted(float $percentage = 100, bool $passed = true): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QuizAttemptStatus::Submitted,
            'submitted_at' => now(),
            'score' => $percentage,
            'max_score' => 100,
            'percentage' => $percentage,
            'is_passed' => $passed,
        ]);
    }
}
