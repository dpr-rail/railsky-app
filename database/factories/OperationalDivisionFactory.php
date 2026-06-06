<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OperationalDivision>
 */
class OperationalDivisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('??##'),
            'type' => fake()->randomElement(['eiu', 'evu']),
            'status' => 'active',
            'is_primary' => false,
        ];
    }
}
