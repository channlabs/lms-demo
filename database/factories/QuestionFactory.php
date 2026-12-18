<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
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
            'type' => QuestionType::SingleChoice,
            'body' => rtrim(fake()->sentence(), '.').'?',
            'explanation' => null,
            'points' => 1,
            'position' => 1,
        ];
    }

    /**
     * Give the question options; `$correct` lists the zero-based indexes of the right answers.
     *
     * @param  list<string>  $bodies
     * @param  list<int>  $correct
     */
    public function withOptions(array $bodies, array $correct): static
    {
        return $this->afterCreating(function (Question $question) use ($bodies, $correct): void {
            foreach ($bodies as $index => $body) {
                $question->options()->create([
                    'body' => $body,
                    'is_correct' => in_array($index, $correct, true),
                    'position' => $index + 1,
                ]);
            }
        });
    }
}
