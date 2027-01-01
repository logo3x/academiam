<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'type' => QuestionType::Single,
            'statement' => fake()->sentence().'?',
            'options' => [
                ['text' => 'Correcta', 'is_correct' => true],
                ['text' => 'Incorrecta A', 'is_correct' => false],
                ['text' => 'Incorrecta B', 'is_correct' => false],
            ],
        ];
    }
}
