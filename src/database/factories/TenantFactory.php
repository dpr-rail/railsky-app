<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug();

        return [
            'name' => fake()->company(),
            'slug' => $slug,
            'database_name' => 'tenant_' . $slug,
            'status' => 'active',
            'plan' => 'trial',
            'max_users' => 10,
            'max_operating_units' => 1,
            'has_infrastructure_module' => false,
            'has_personnel_module' => false,
            'has_api_access' => false,
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'country' => 'Deutschland',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ];
    }
}
