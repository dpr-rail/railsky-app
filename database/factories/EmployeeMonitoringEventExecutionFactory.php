<?php

namespace Database\Factories;

use App\Models\EmployeeMonitoring;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeMonitoringEventExecutionFactory extends Factory
{
    protected $model = EmployeeMonitoringEventExecution::class;

    public function definition(): array
    {
        return [
            // TODO(Phase 4): tenant_id still NOT NULL on this table in the SQLite test schema
            // (the Postgres removal migration skips itself for SQLite). Harmless stub value
            // until Phase 4 consolidates the schema.
            'tenant_id' => \App\Models\Settings::current()->id,
            'employee_monitoring_id' => EmployeeMonitoring::factory(),
            'monitoring_event_id' => MonitoringEvent::factory(),
            'status' => 'pending',
            'planned_date' => now()->addDays(7)->format('Y-m-d'),
        ];
    }

    public function completed(): static
    {
        return $this->state([
            'status' => 'completed',
            'executed_at' => now()->subDay(),
        ]);
    }
}
