<?php

namespace Database\Factories;

use App\Models\MonitoringEventType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringEventType>
 */
class MonitoringEventTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('EVT-??##'),
            'name' => fake()->words(3, true),
            'name_de' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'description_de' => fake()->sentence(),
            'requires_documentation' => false,
            'allows_scoring' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
            'send_authority_email' => false,
        ];
    }
}
