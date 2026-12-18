<?php

namespace Database\Factories;

use App\Enums\LessonType;
use App\Enums\VideoProvider;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'course_id' => fn (array $attributes): int => Section::query()->whereKey($attributes['section_id'])->sole()->course_id,
            'title' => rtrim(fake()->sentence(4), '.'),
            'type' => LessonType::Text,
            'content' => '<p>'.fake()->paragraph().'</p>',
            'duration_minutes' => fake()->numberBetween(5, 30),
            'is_preview' => false,
            'position' => 1,
        ];
    }

    /**
     * Indicate that the lesson is a YouTube video.
     */
    public function video(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => LessonType::Video,
            'video_provider' => VideoProvider::Youtube,
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }

    /**
     * Indicate that the lesson is a downloadable file lesson.
     */
    public function file(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => LessonType::File,
        ]);
    }
}
