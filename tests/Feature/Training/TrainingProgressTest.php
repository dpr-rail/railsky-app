<?php

use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Services\TrainingProgressService;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
    $this->service = app(TrainingProgressService::class);

    $division = OperationalDivision::create([
        'name' => 'Progress Division',
        'code' => 'PRG-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $trainee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $manager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);

    $this->assignment = TrainingAssignment::factory()->create([
        'employee_id' => $trainee->id,
        'training_manager_id' => $manager->id,
        'target_function_id' => EmployeeFunction::factory()->create()->id,
        'professional_experience_type_id' => ProfessionalExperienceType::factory()->create()->id,
        'status' => 'active',
    ]);
});

it('returns 100 percent progress when no items exist', function () {
    $progress = $this->service->calculateAssignmentProgress($this->assignment);

    expect($progress['overall_percentage'])->toBe(100)
        ->and($progress['is_completed'])->toBeTrue()
        ->and($progress['total_required'])->toBe(0)
        ->and($progress['total_completed'])->toBe(0);
});

it('returns 0 percent when content items have no completions', function () {
    TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 4,
        'completed_repetitions' => 0,
    ]);

    $this->assignment->unsetRelation('contentItems');
    $progress = $this->service->calculateAssignmentProgress($this->assignment);

    expect($progress['overall_percentage'])->toBe(0)
        ->and($progress['is_completed'])->toBeFalse();
});

it('calculates correct percentage for partial completion', function () {
    TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 4,
        'completed_repetitions' => 2,
    ]);

    $this->assignment->unsetRelation('contentItems');
    $progress = $this->service->calculateContentProgress($this->assignment);

    expect($progress['total_required'])->toBe(4)
        ->and($progress['total_completed'])->toBe(2)
        ->and($progress['percentage'])->toBe(50);
});

it('calculates route location progress separately from content progress', function () {
    TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 2,
        'completed_repetitions' => 2, // complete
    ]);

    $deploymentLocation = \App\Models\DeploymentLocation::create([
        'operational_division_id' => $this->assignment->employee->operational_division_id,
        'name' => 'Test Location',
        'code' => 'TL-01',
    ]);

    TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => null,
        'training_location_id' => null,
        'learning_unit_type_id' => \App\Models\LearningUnitType::factory()->create()->id,
        'required_repetitions' => 4,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => false,
    ]);

    $this->assignment->unsetRelation('contentItems');
    $this->assignment->unsetRelation('routeLocationItems');
    $progress = $this->service->calculateAssignmentProgress($this->assignment);

    expect($progress['content_progress']['percentage'])->toBe(100)
        ->and($progress['route_location_progress']['percentage'])->toBe(0)
        ->and($progress['overall_percentage'])->toBe(33); // 2/6 = 33%
});

it('requires both outbound and return completion independently when applies_to_return_trip is true', function () {
    $deploymentLocation = \App\Models\DeploymentLocation::create([
        'operational_division_id' => $this->assignment->employee->operational_division_id,
        'name' => 'Return Trip Location',
        'code' => 'RTL-01',
    ]);

    $item = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => \App\Models\TrainingRoute::create(['name' => 'Return Route', 'code' => 'RR-1', 'is_active' => true])->id,
        'learning_unit_type_id' => \App\Models\LearningUnitType::factory()->create()->id,
        'required_repetitions' => 3,
        'completed_repetitions_outbound' => 3,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => true,
    ]);

    expect($item->totalRequiredSlots())->toBe(6)
        ->and($item->totalCompletedSlots())->toBe(3)
        ->and($item->completionPercentage())->toBe(50)
        ->and($item->isCompleted())->toBeFalse();

    $item->update(['completed_repetitions_return' => 3]);
    $item->refresh();

    expect($item->totalCompletedSlots())->toBe(6)
        ->and($item->completionPercentage())->toBe(100)
        ->and($item->isCompleted())->toBeTrue();
});

it('auto-completes assignment when all items are finished', function () {
    $item = TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 1,
        'completed_repetitions' => 0,
    ]);

    $this->service->incrementContentItemCompletion($item);

    $this->assignment->refresh();
    expect($this->assignment->status)->toBe('completed')
        ->and($this->assignment->actual_completion_date)->not->toBeNull();
});

it('does not auto-complete if only some items are finished', function () {
    $item1 = TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 1,
        'completed_repetitions' => 0,
    ]);
    TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 3,
        'completed_repetitions' => 0,
    ]);

    $this->service->incrementContentItemCompletion($item1);

    $this->assignment->refresh();
    expect($this->assignment->status)->toBe('active');
});

it('getContentItemProgress returns correct details for a single item', function () {
    $item = TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => \App\Models\TrainingContentType::factory()->create()->id,
        'required_repetitions' => 5,
        'completed_repetitions' => 3,
    ]);

    $progress = $this->service->getContentItemProgress($item);

    expect($progress['required'])->toBe(5)
        ->and($progress['completed'])->toBe(3)
        ->and($progress['remaining'])->toBe(2)
        ->and($progress['percentage'])->toBe(60)
        ->and($progress['is_completed'])->toBeFalse();
});
