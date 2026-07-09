<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeMonitoringFactory extends Factory
{
    protected $model = EmployeeMonitoring::class;

    public function definition(): array
    {
        return [
            // TODO(Phase 4): tenant_id still NOT NULL on this table in the SQLite test schema
            // (the Postgres removal migration skips itself for SQLite). Harmless stub value
            // until Phase 4 consolidates the schema.
            'tenant_id' => \App\Models\Settings::current()->id,
            'employee_id' => Employee::factory(),
            'monitoring_type' => 'periodic',
            'reason' => 'Regular monitoring cycle',
            'start_date' => now()->subMonths(3)->format('Y-m-d'),
            'status' => 'active',
            'created_by' => User::factory(),
        ];
    }
}
