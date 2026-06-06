<?php

namespace Database\Factories;

use App\Models\ExamRegistrationForm;
use App\Models\ExamType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamRegistrationForm>
 */
class ExamRegistrationFormFactory extends Factory
{
    protected $model = ExamRegistrationForm::class;

    public function definition(): array
    {
        return [
            'exam_type_id' => ExamType::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'schema' => ['fields' => []],
            'is_active' => true,
        ];
    }
}
