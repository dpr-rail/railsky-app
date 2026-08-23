<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmployeeFunction>
 */
class EmployeeFunctionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->jobTitle(),
            'code' => fake()->unique()->bothify('FN-??##'),
            'description' => fake()->sentence(),
            'is_driver_function' => false,
            'is_safety_critical' => false,
            'requires_medical_exam' => false,
            'requires_qualifications' => true,
            'requires_language_skills' => true,
            'requires_monitoring' => true,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }

    public function driverFunction(): static
    {
        return $this->state(['is_driver_function' => true, 'is_safety_critical' => true]);
    }
}
