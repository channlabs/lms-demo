<?php

namespace Database\Factories;

use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory()->state(['type' => LessonType::Quiz, 'content' => null]),
            'instructions' => fake()->sentence(),
            'time_limit_minutes' => null,
            'max_attempts' => null,
            'passing_score' => 70,
            'shuffle_questions' => false,
            'show_answers' => true,
            'is_required' => true,
        ];
    }
}
