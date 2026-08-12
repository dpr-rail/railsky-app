<?php

namespace Database\Factories;

use App\Models\MonitoringCycle;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonitoringCycleFactory extends Factory
{
    protected $model = MonitoringCycle::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' Monitoring',
            'code' => strtoupper(fake()->unique()->lexify('CYCLE-????')),
            'frequency_months' => fake()->randomElement([6, 12, 24]),
            'is_active' => true,
        ];
    }
}
