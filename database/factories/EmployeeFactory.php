<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => \App\Models\Tenant::factory(),
            'operational_division_id' => 1, // Assuming a division exists
            'employee_number' => fake()->unique()->numerify('EMP-####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->date('Y-m-d', '-25 years'),
            'nationality' => 'German',
            'gender' => fake()->randomElement(['male', 'female', 'other']),
            'country' => 'Germany',
            'entry_date' => fake()->date('Y-m-d', 'now'),
            'employment_type' => 'full_time',
            'contract_type' => 'permanent',
            'weekly_hours' => 40.00,
            'vacation_days' => 30,
            'position' => fake()->jobTitle(),
            'status' => 'active',
        ];
    }
}
