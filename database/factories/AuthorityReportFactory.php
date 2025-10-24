<?php

namespace Database\Factories;

use App\Models\AuthorityReport;
use App\Models\Tenant;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorityReportFactory extends Factory
{
    protected $model = AuthorityReport::class;

    public function definition(): array
    {
        $tenant = Tenant::factory()->create();
        $employee = Employee::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        return [
            'tenant_id' => $tenant->id,
            'employee_id' => $employee->id,
            'created_by_user_id' => $user->id,
            'report_type' => $this->faker->randomElement([
                AuthorityReport::TYPE_EMPLOYMENT_START,
                AuthorityReport::TYPE_EMPLOYMENT_END,
                AuthorityReport::TYPE_COMPETENCE_CHECK,
                AuthorityReport::TYPE_INFORMAL,
            ]),
            'status' => AuthorityReport::STATUS_DRAFT,
            'subject' => $this->faker->sentence(),
            'body' => $this->faker->paragraph(),
            'email_from' => $this->faker->email(),
            'email_to' => $this->faker->email(),
        ];
    }

    public function employmentStart()
    {
        return $this->state(fn (array $attributes) => [
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
        ]);
    }

    public function employmentEnd()
    {
        return $this->state(fn (array $attributes) => [
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_END,
        ]);
    }

    public function competenceCheck()
    {
        return $this->state(fn (array $attributes) => [
            'report_type' => AuthorityReport::TYPE_COMPETENCE_CHECK,
        ]);
    }

    public function informal()
    {
        return $this->state(fn (array $attributes) => [
            'report_type' => AuthorityReport::TYPE_INFORMAL,
        ]);
    }

    public function draft()
    {
        return $this->state(fn (array $attributes) => [
            'status' => AuthorityReport::STATUS_DRAFT,
        ]);
    }

    public function queued()
    {
        return $this->state(fn (array $attributes) => [
            'status' => AuthorityReport::STATUS_QUEUED,
        ]);
    }

    public function sent()
    {
        return $this->state(fn (array $attributes) => [
            'status' => AuthorityReport::STATUS_SENT,
            'sent_at' => now(),
        ]);
    }

    public function failed()
    {
        return $this->state(fn (array $attributes) => [
            'status' => AuthorityReport::STATUS_FAILED,
            'error_message' => $this->faker->sentence(),
        ]);
    }
}
