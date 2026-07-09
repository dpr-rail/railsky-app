<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use App\Models\MonitoringEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonitoringEventFactory extends Factory
{
    protected $model = MonitoringEvent::class;

    public function definition(): array
    {
        // SQLite test env retains original columns (monitoring_cycle_id / monitoring_event_type_id
        // were added by a migration that skips SQLite)
        return [
            // TODO(Phase 4): tenant_id still NOT NULL on this table in the SQLite test schema
            // (the Postgres removal migration skips itself for SQLite). Harmless stub value
            // until Phase 4 consolidates the schema.
            'tenant_id' => \App\Models\Settings::current()->id,
            'employee_monitoring_id' => EmployeeMonitoring::factory(),
            'event_type' => 'observation',
            'event_date' => now()->subDays(7),
            'observer_employee_id' => Employee::factory(),
        ];
    }
}
