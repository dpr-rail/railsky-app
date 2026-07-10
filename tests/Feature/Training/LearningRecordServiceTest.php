<?php

use App\Models\DeploymentLocation;
use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\LearningUnitType;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingRoute;
use App\Services\LearningRecordService;
use App\Services\TrainingProgressService;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
    $this->service = app(LearningRecordService::class);
    $this->progressService = app(TrainingProgressService::class);

    $division = OperationalDivision::create([
        'name' => 'Learning Record Division',
        'code' => 'LR-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $trainee = Employee::factory()->create(['tenant_id' => $this->tenant->id, 'operational_division_id' => $division->id]);
    $manager = Employee::factory()->create(['tenant_id' => $this->tenant->id, 'operational_division_id' => $division->id]);

    $this->assignment = TrainingAssignment::factory()->create([
        'employee_id' => $trainee->id,
        'training_manager_id' => $manager->id,
        'target_function_id' => EmployeeFunction::factory()->create()->id,
        'professional_experience_type_id' => ProfessionalExperienceType::factory()->create()->id,
        'status' => 'active',
    ]);

    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $division->id,
        'name' => 'LRS Location',
        'code' => 'LRS-01',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create(['name' => 'LRS Route', 'code' => 'LRS-R1', 'is_active' => true]);
    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $this->itemWithReturn = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 1,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => true,
    ]);

    $this->deploymentLocation = $deploymentLocation;
    $this->route = $route;
    $this->learningUnitType = $learningUnitType;
});

it('increments only the return counter for a return-trip session on an item that requires return trips', function () {
    $this->progressService->incrementRouteLocationItemCompletion($this->itemWithReturn, true);

    $this->itemWithReturn->refresh();

    expect($this->itemWithReturn->completed_repetitions_outbound)->toBe(0)
        ->and($this->itemWithReturn->completed_repetitions_return)->toBe(1);
});

it('increments only the outbound counter for an outbound session', function () {
    $this->progressService->incrementRouteLocationItemCompletion($this->itemWithReturn, false);

    $this->itemWithReturn->refresh();

    expect($this->itemWithReturn->completed_repetitions_outbound)->toBe(1)
        ->and($this->itemWithReturn->completed_repetitions_return)->toBe(0);
});

it('treats a return-trip session as outbound when the item does not require return trips (defensive)', function () {
    $itemWithoutReturn = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 1,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => false,
    ]);

    $this->progressService->incrementRouteLocationItemCompletion($itemWithoutReturn, true);

    $itemWithoutReturn->refresh();

    expect($itemWithoutReturn->completed_repetitions_outbound)->toBe(1)
        ->and($itemWithoutReturn->completed_repetitions_return)->toBe(0);
});

it('only auto-completes the assignment once both outbound and return sessions are confirmed', function () {
    $outboundRecord = $this->service->createRouteLocationLearningRecord([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_route_location_item_id' => $this->itemWithReturn->id,
        'trainee_employee_id' => $this->assignment->employee_id,
        'completed_date' => now()->toDateString(),
        'is_return_trip' => false,
        'external_trainer_name' => 'Externer Ausbilder',
    ]);

    expect($outboundRecord->status)->toBe('confirmed');

    $this->assignment->refresh();
    expect($this->assignment->status)->toBe('active');
    expect($this->itemWithReturn->fresh()->isCompleted())->toBeFalse();

    $returnRecord = $this->service->createRouteLocationLearningRecord([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_route_location_item_id' => $this->itemWithReturn->id,
        'trainee_employee_id' => $this->assignment->employee_id,
        'completed_date' => now()->toDateString(),
        'is_return_trip' => true,
        'external_trainer_name' => 'Externer Ausbilder',
    ]);

    expect($returnRecord->status)->toBe('confirmed');
    expect($this->itemWithReturn->fresh()->isCompleted())->toBeTrue();

    $this->assignment->refresh();
    expect($this->assignment->status)->toBe('completed')
        ->and($this->assignment->actual_completion_date)->not->toBeNull();
});
