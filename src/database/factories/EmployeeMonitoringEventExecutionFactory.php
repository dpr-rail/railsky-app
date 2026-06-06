<?php

namespace Database\Factories;

use App\Models\EmployeeMonitoring;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEvent;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeMonitoringEventExecutionFactory extends Factory
{
    protected $model = EmployeeMonitoringEventExecution::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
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
