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
            'employee_monitoring_id' => EmployeeMonitoring::factory(),
            'event_type' => 'observation',
            'event_date' => now()->subDays(7),
            'observer_employee_id' => Employee::factory(),
        ];
    }
}
