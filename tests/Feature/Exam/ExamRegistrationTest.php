<?php

use App\Models\Employee;
use App\Models\ExamRegistration;
use App\Models\ExamRegistrationForm;
use App\Models\ExamType;
use App\Models\ExamTypeSequence;
use App\Models\OperationalDivision;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);

    $this->division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Exam Division',
        'code' => 'EXM-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $this->candidate = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $this->examType = ExamType::factory()->create();
    $this->sequence = ExamTypeSequence::factory()->create([
        'exam_type_id' => $this->examType->id,
        'sequence_order' => 1,
        'prerequisite_sequence_id' => null,
    ]);
    $this->form = ExamRegistrationForm::factory()->create([
        'exam_type_id' => $this->examType->id,
    ]);
});

it('can create an exam registration with submitted status', function () {
    $registration = ExamRegistration::create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
        'form_responses' => [],
        'status' => 'submitted',
    ]);

    expect($registration)->toBeInstanceOf(ExamRegistration::class)
        ->and($registration->status)->toBe('submitted')
        ->and($registration->employee_id)->toBe($this->candidate->id);
});

it('registration in submitted status can be approved', function () {
    $registration = ExamRegistration::factory()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
        'status' => 'submitted',
    ]);

    expect($registration->canBeApproved())->toBeTrue();
});

it('registration in draft status cannot be approved', function () {
    $registration = ExamRegistration::factory()->draft()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
    ]);

    expect($registration->canBeApproved())->toBeFalse();
});

it('registration in draft or rejected status is editable', function () {
    $draft = ExamRegistration::factory()->draft()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
    ]);

    $rejected = ExamRegistration::factory()->rejected()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
    ]);

    expect($draft->isEditable())->toBeTrue()
        ->and($rejected->isEditable())->toBeTrue();
});

it('approved registration is not editable', function () {
    $registration = ExamRegistration::factory()->approved()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
    ]);

    expect($registration->isEditable())->toBeFalse();
});

it('registration can be rejected with a reason', function () {
    $registration = ExamRegistration::create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
        'form_responses' => [],
        'status' => 'submitted',
    ]);

    $registration->update([
        'status' => 'rejected',
        'rejection_reason' => 'Missing prerequisite certification',
    ]);

    expect($registration->status)->toBe('rejected')
        ->and($registration->rejection_reason)->toBe('Missing prerequisite certification')
        ->and($registration->isEditable())->toBeTrue();
});

it('sequence with no prerequisites allows first-time registration', function () {
    expect($this->sequence->prerequisite_sequence_id)->toBeNull();

    $registration = ExamRegistration::create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'exam_type_sequence_id' => $this->sequence->id,
        'exam_registration_form_id' => $this->form->id,
        'form_responses' => [],
        'status' => 'submitted',
    ]);

    expect($registration)->not->toBeNull();
});

it('sequence with prerequisite references an earlier sequence', function () {
    $retakeSequence = ExamTypeSequence::factory()->create([
        'exam_type_id' => $this->examType->id,
        'sequence_order' => 2,
        'prerequisite_sequence_id' => $this->sequence->id,
        'prerequisite_result' => 'failed',
    ]);

    expect($retakeSequence->prerequisite_sequence_id)->toBe($this->sequence->id)
        ->and($retakeSequence->prerequisite_result)->toBe('failed');
});
