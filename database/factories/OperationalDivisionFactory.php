<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OperationalDivision>
 */
class OperationalDivisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            // TODO(Phase 4): tenant_id still NOT NULL on this table in the SQLite test schema
            // (the Postgres removal migration skips itself for SQLite). Harmless stub value
            // until Phase 4 consolidates the schema.
            'tenant_id' => \App\Models\Settings::current()->id,
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('??##'),
            'type' => fake()->randomElement(['eiu', 'evu']),
            'status' => 'active',
            'is_primary' => false,
        ];
    }
}
