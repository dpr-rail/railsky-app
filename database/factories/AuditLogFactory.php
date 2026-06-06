<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => null,
            'user_email' => fake()->safeEmail(),
            'user_name' => fake()->name(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'event' => fake()->randomElement(['created', 'updated', 'deleted']),
            'auditable_type' => 'App\\Models\\Employee',
            'auditable_id' => fake()->randomNumber(5),
            'auditable_label' => fake()->name(),
            'old_values' => null,
            'new_values' => ['first_name' => fake()->firstName()],
            'changed_fields' => null,
            'tags' => null,
            'url' => fake()->url(),
            'http_method' => 'POST',
        ];
    }

    public function forEvent(string $event): static
    {
        return $this->state(['event' => $event]);
    }
}
