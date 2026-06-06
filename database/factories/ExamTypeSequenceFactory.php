<?php

namespace Database\Factories;

use App\Models\ExamType;
use App\Models\ExamTypeSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamTypeSequence>
 */
class ExamTypeSequenceFactory extends Factory
{
    protected $model = ExamTypeSequence::class;

    public function definition(): array
    {
        return [
            'exam_type_id' => ExamType::factory(),
            'name' => fake()->words(2, true),
            'code' => fake()->unique()->bothify('SEQ-??##'),
            'sequence_order' => 1,
            'prerequisite_sequence_id' => null,
            'prerequisite_result' => 'any',
            'is_active' => true,
        ];
    }
}
