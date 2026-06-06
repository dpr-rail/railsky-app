<?php

use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingAssignment;
use App\Models\TrainingContentRequirement;
use App\Models\TrainingContentType;
use App\Services\TrainingAssignmentService;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
    $this->service = app(TrainingAssignmentService::class);

    $this->division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Training Division',
        'code' => 'TRN-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $this->trainee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $this->trainingManager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $this->targetFunction = EmployeeFunction::factory()->create([
        'tenant_id' => $this->tenant->id,
    ]);

    $this->experienceType = ProfessionalExperienceType::factory()->create();
});

it('creates a training assignment with auto-populated content items from requirements', function () {
    $contentType1 = TrainingContentType::factory()->create(['is_active' => true]);
    $contentType2 = TrainingContentType::factory()->create(['is_active' => true]);

    TrainingContentRequirement::create([
        'training_content_type_id' => $contentType1->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'required_repetitions' => 3,
    ]);
    TrainingContentRequirement::create([
        'training_content_type_id' => $contentType2->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'required_repetitions' => 5,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
    ]);

    expect($assignment)->toBeInstanceOf(TrainingAssignment::class)
        ->and($assignment->contentItems)->toHaveCount(2);

    $item1 = $assignment->contentItems->firstWhere('training_content_type_id', $contentType1->id);
    $item2 = $assignment->contentItems->firstWhere('training_content_type_id', $contentType2->id);

    expect($item1->required_repetitions)->toBe(3)
        ->and($item1->completed_repetitions)->toBe(0)
        ->and($item2->required_repetitions)->toBe(5)
        ->and($item2->completed_repetitions)->toBe(0);
});

it('does not include inactive content types in auto-fill', function () {
    $activeType = TrainingContentType::factory()->create(['is_active' => true]);
    $inactiveType = TrainingContentType::factory()->create(['is_active' => false]);

    TrainingContentRequirement::create([
        'training_content_type_id' => $activeType->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'required_repetitions' => 2,
    ]);
    TrainingContentRequirement::create([
        'training_content_type_id' => $inactiveType->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'required_repetitions' => 2,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
    ]);

    expect($assignment->contentItems)->toHaveCount(1);
    expect($assignment->contentItems->first()->training_content_type_id)->toBe($activeType->id);
});

it('training manager can reduce required_repetitions with justification', function () {
    $contentType = TrainingContentType::factory()->create(['is_active' => true]);
    TrainingContentRequirement::create([
        'training_content_type_id' => $contentType->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'required_repetitions' => 5,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
    ]);

    $contentItem = $assignment->contentItems->first();
    $justification = 'Experienced candidate, reduction approved by training committee';

    $this->service->modifyAssignmentItems($assignment, [
        'content_items' => [
            ['id' => $contentItem->id, 'required_repetitions' => 2],
        ],
    ], $justification);

    $contentItem->refresh();
    $assignment->refresh();

    expect($contentItem->required_repetitions)->toBe(2)
        ->and($contentItem->modification_reason)->toBe($justification)
        ->and($assignment->justification_for_reduction)->toBe($justification);
});

it('creates assignment with default draft status', function () {
    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
    ]);

    expect($assignment->status)->toBe('draft');
});

it('creates an empty assignment when no requirements exist for experience type', function () {
    $emptyExperience = ProfessionalExperienceType::factory()->create();

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $emptyExperience->id,
        'start_date' => now()->toDateString(),
    ]);

    expect($assignment->contentItems)->toBeEmpty();
});

it('can add additional content items to an existing assignment', function () {
    $assignment = TrainingAssignment::factory()->create([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    $contentType = TrainingContentType::factory()->create(['is_active' => true]);

    $this->service->modifyAssignmentItems($assignment, [
        'content_items' => [
            [
                'training_content_type_id' => $contentType->id,
                'required_repetitions' => 3,
            ],
        ],
    ]);

    $assignment->refresh();
    expect($assignment->contentItems)->toHaveCount(1)
        ->and($assignment->contentItems->first()->training_content_type_id)->toBe($contentType->id)
        ->and($assignment->contentItems->first()->required_repetitions)->toBe(3);
});
