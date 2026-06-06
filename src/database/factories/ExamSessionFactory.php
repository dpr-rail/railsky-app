<?php

namespace Database\Factories;

use App\Models\ExamRegistration;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSession>
 */
class ExamSessionFactory extends Factory
{
    protected $model = ExamSession::class;

    public function definition(): array
    {
        $registration = ExamRegistration::factory()->create();

        return [
            'exam_registration_id' => $registration->id,
            'exam_type_id' => $registration->exam_type_id,
            'scheduled_date' => now()->addDays(14),
            'location' => fake()->city(),
            'status' => 'scheduled',
        ];
    }
}
