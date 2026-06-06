<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingAssignment>
 */
class TrainingAssignmentFactory extends Factory
{
    protected $model = TrainingAssignment::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'target_function_id' => EmployeeFunction::factory(),
            'training_manager_id' => Employee::factory(),
            'professional_experience_type_id' => ProfessionalExperienceType::factory(),
            'start_date' => now()->toDateString(),
            'expected_completion_date' => now()->addMonths(6)->toDateString(),
            'actual_completion_date' => null,
            'status' => 'draft',
            'notes' => null,
            'justification_for_reduction' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function completed(): static
    {
        return $this->state([
            'status' => 'completed',
            'actual_completion_date' => now()->toDateString(),
        ]);
    }
}
