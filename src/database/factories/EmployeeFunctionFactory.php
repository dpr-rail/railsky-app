<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmployeeFunction>
 */
class EmployeeFunctionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->jobTitle(),
            'code' => fake()->unique()->bothify('FN-??##'),
            'description' => fake()->sentence(),
            'is_driver_function' => false,
            'is_safety_critical' => false,
            'requires_medical_exam' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }

    public function driverFunction(): static
    {
        return $this->state(['is_driver_function' => true, 'is_safety_critical' => true]);
    }
}
