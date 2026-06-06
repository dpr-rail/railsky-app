<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\ExamRegistration;
use App\Models\ExamRegistrationForm;
use App\Models\ExamType;
use App\Models\ExamTypeSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamRegistration>
 */
class ExamRegistrationFactory extends Factory
{
    protected $model = ExamRegistration::class;

    public function definition(): array
    {
        $examType = ExamType::factory()->create();
        $sequence = ExamTypeSequence::factory()->create(['exam_type_id' => $examType->id]);
        $form = ExamRegistrationForm::factory()->create(['exam_type_id' => $examType->id]);

        return [
            'employee_id' => Employee::factory(),
            'exam_type_id' => $examType->id,
            'exam_type_sequence_id' => $sequence->id,
            'exam_registration_form_id' => $form->id,
            'form_responses' => [],
            'uploaded_files' => null,
            'status' => 'submitted',
            'rejection_reason' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function approved(): static
    {
        return $this->state(['status' => 'approved']);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state([
            'status' => 'rejected',
            'rejection_reason' => $reason ?? 'Prerequisites not met',
        ]);
    }
}
