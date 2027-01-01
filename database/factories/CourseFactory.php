<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => $title = fake()->unique()->sentence(4),
            'slug' => Str::slug($title),
            'summary' => fake()->sentence(),
            'hours' => 40,
            'price' => 90000,
            'status' => CourseStatus::Published,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => CourseStatus::Draft]);
    }

    public function withLessons(int $count = 2): static
    {
        return $this->has(Lesson::factory()->count($count)->sequence(fn ($sequence) => ['position' => $sequence->index + 1]));
    }
}
