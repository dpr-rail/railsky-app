<?php

namespace Database\Factories;

use App\Models\AdditionalCertificate;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdditionalCertificateFactory extends Factory
{
    protected $model = AdditionalCertificate::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'certificate_number' => 'AC-'.$this->faker->unique()->numerify('####-###'),
            'issue_date' => $this->faker->dateTimeBetween('-5 years', '-1 year')->format('Y-m-d'),
            'expiry_date' => $this->faker->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
            'issuing_authority' => 'DB Netz AG',
            'has_class_a' => false,
            'class_b_type' => null,
            'language_skills' => [['language' => 'DE', 'level' => 'C1']],
            'status' => 'valid',
        ];
    }

    public function valid(): static
    {
        return $this->state(['status' => 'valid']);
    }

    public function expired(): static
    {
        return $this->state([
            'status' => 'expired',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
        ]);
    }

    public function withClassA(): static
    {
        return $this->state(['has_class_a' => true]);
    }
}
