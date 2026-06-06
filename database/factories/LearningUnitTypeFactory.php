<?php

namespace Database\Factories;

use App\Models\LearningUnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningUnitType>
 */
class LearningUnitTypeFactory extends Factory
{
    protected $model = LearningUnitType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => fake()->unique()->bothify('LUT-??##'),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement(['route', 'location', 'content']),
            'requires_trainer_confirmation' => true,
            'is_active' => true,
        ];
    }
}
