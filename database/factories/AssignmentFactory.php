<?php

namespace Database\Factories;

use App\Enums\LessonType;
use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory()->state(['type' => LessonType::Assignment, 'content' => null]),
            'instructions' => '<p>'.fake()->paragraph().'</p>',
            'due_at' => now()->addWeek(),
            'max_score' => 100,
            'submission_type' => SubmissionType::Both,
            'allowed_extensions' => null,
            'max_file_size_kb' => 10240,
            'allow_late' => false,
        ];
    }
}
