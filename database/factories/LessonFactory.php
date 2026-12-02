<?php

namespace Database\Factories;

use App\Models\CourseModule;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    public function definition(): array
    {
        $title = fake()->unique()->words(4, true);

        return [
            'module_id' => CourseModule::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'description' => fake()->paragraph(),
            'duration_minutes' => fake()->numberBetween(5, 45),
            'is_free_preview' => false,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function freePreview(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_free_preview' => true,
        ]);
    }
}
