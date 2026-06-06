<?php

namespace Database\Factories;

use App\Models\OperationalDivision;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'operational_division_id' => OperationalDivision::factory(),
            'employee_number' => fake()->unique()->numerify('EMP-####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->date('Y-m-d', '-25 years'),
            'nationality_code' => 'DE',
            'gender' => fake()->randomElement(['male', 'female', 'other']),
            'country' => 'Germany',
            'entry_date' => fake()->date('Y-m-d', '-1 years'),
            'employment_type' => 'full_time',
            'contract_type' => 'permanent',
            'weekly_hours' => 40.00,
            'vacation_days' => 30,
            'position' => fake()->jobTitle(),
            'status' => 'active',
        ];
    }
}
