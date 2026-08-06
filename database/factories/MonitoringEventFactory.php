<?php

namespace Database\Factories;

use App\Models\MonitoringCycle;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventType;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonitoringEventFactory extends Factory
{
    protected $model = MonitoringEvent::class;

    public function definition(): array
    {
        return [
            'monitoring_cycle_id' => MonitoringCycle::factory(),
            'monitoring_event_type_id' => MonitoringEventType::factory(),
            'name' => fake()->words(3, true),
        ];
    }
}
