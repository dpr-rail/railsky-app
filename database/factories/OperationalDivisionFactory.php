<?php

namespace Database\Factories;

use App\Models\OperationalDivision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperationalDivision>
 */
class OperationalDivisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('??##'),
            'type' => fake()->randomElement(['eiu', 'evu']),
            'status' => 'active',
            'is_primary' => false,
        ];
    }
}
