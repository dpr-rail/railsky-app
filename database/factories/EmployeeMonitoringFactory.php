<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeMonitoringFactory extends Factory
{
    protected $model = EmployeeMonitoring::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            // monitoring_cycle_id is nullable - pass one explicitly where the test needs it linked.
            'monitoring_type' => 'periodic',
            'start_date' => now()->subMonths(3)->format('Y-m-d'),
            'status' => 'active',
        ];
    }
}
