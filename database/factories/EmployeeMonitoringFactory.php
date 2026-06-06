<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeMonitoringFactory extends Factory
{
    protected $model = EmployeeMonitoring::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'employee_id' => Employee::factory(),
            'monitoring_type' => 'periodic',
            'reason' => 'Regular monitoring cycle',
            'start_date' => now()->subMonths(3)->format('Y-m-d'),
            'status' => 'active',
            'created_by' => User::factory(),
        ];
    }
}
