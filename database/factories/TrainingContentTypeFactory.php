<?php

namespace Database\Factories;

use App\Models\TrainingContentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingContentType>
 */
class TrainingContentTypeFactory extends Factory
{
    protected $model = TrainingContentType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => fake()->unique()->bothify('TCT-??##'),
            'description' => fake()->sentence(),
            'measurement_unit' => fake()->randomElement(['hours', 'shifts', 'days', 'count']),
            'minimum_duration' => null,
            'has_alternative_ratio' => false,
            'alternative_ratio_label' => null,
            'alternative_ratio_value' => null,
            'is_active' => true,
        ];
    }
}
