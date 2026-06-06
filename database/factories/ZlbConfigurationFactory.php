<?php

namespace Database\Factories;

use App\Models\ZlbConfiguration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<ZlbConfiguration>
 */
class ZlbConfigurationFactory extends Factory
{
    protected $model = ZlbConfiguration::class;

    public function definition(): array
    {
        // Create a minimal InfLine directly — no factory exists for it
        $line = DB::table('inf_lines')->insertGetId([
            'code' => fake()->unique()->bothify('LINE-####'),
            'name' => fake()->words(3, true),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'inf_line_id' => $line,
            'name' => fake()->words(2, true).' ZLB',
            'zugleiter_standort' => fake()->city(),
            'is_active' => true,
        ];
    }
}
