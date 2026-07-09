<?php

namespace Database\Factories;

use App\Models\AuthorityReport;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorityReportFactory extends Factory
{
    protected $model = AuthorityReport::class;

    public function definition(): array
    {
        return [
            // TODO(Phase 4): tenant_id still NOT NULL on this table in the SQLite test schema
            // (the Postgres removal migration skips itself for SQLite). Harmless stub value
            // until Phase 4 consolidates the schema.
            'tenant_id' => \App\Models\Settings::current()->id,
            'employee_id' => Employee::factory(),
            'report_type' => $this->faker->randomElement([
                AuthorityReport::TYPE_EMPLOYMENT_START,
                AuthorityReport::TYPE_EMPLOYMENT_END,
                AuthorityReport::TYPE_COMPETENCE_CHECK,
                AuthorityReport::TYPE_INFORMAL,
            ]),
            'status' => AuthorityReport::STATUS_DRAFT,
            'direction' => AuthorityReport::DIRECTION_OUTGOING,
            'subject' => $this->faker->sentence(),
            'body' => $this->faker->paragraph(),
            'email_from' => $this->faker->email(),
            'email_to' => $this->faker->email(),
        ];
    }

    public function employmentStart(): static
    {
        return $this->state(['report_type' => AuthorityReport::TYPE_EMPLOYMENT_START]);
    }

    public function employmentEnd(): static
    {
        return $this->state(['report_type' => AuthorityReport::TYPE_EMPLOYMENT_END]);
    }

    public function competenceCheck(): static
    {
        return $this->state(['report_type' => AuthorityReport::TYPE_COMPETENCE_CHECK]);
    }

    public function informal(): static
    {
        return $this->state(['report_type' => AuthorityReport::TYPE_INFORMAL]);
    }

    public function draft(): static
    {
        return $this->state(['status' => AuthorityReport::STATUS_DRAFT]);
    }

    public function queued(): static
    {
        return $this->state(['status' => AuthorityReport::STATUS_QUEUED]);
    }

    public function sent(): static
    {
        return $this->state(['status' => AuthorityReport::STATUS_SENT, 'sent_at' => now()]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => AuthorityReport::STATUS_FAILED,
            'error_message' => $this->faker->sentence(),
        ]);
    }
}
