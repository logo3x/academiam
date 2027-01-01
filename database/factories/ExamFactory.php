<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => 'Evaluación final',
            'max_attempts' => 3,
            'passing_score' => 70,
        ];
    }

    public function withQuestions(int $count = 4): static
    {
        return $this->has(Question::factory()->count($count));
    }
}
