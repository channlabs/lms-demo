<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssignmentSubmission>
 */
class AssignmentSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'user_id' => User::factory()->student(),
            'text_content' => fake()->paragraph(),
            'status' => SubmissionStatus::Submitted,
            'is_late' => false,
            'submitted_at' => now(),
        ];
    }

    /**
     * Indicate that the submission has been graded.
     */
    public function graded(float $score = 80): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubmissionStatus::Graded,
            'score' => $score,
            'feedback' => fake()->sentence(),
            'graded_at' => now(),
        ]);
    }
}
