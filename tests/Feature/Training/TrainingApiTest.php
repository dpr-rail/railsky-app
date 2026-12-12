<?php

use App\Models\DeploymentLocation;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\LearningUnitType;
use App\Models\OperationalDivision;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingContentType;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteSection;
use App\Models\User;
use App\Services\LearningRecordService;
use App\Services\ModuleAccessService;
use Database\Seeders\TrainingManagementRolesAndPermissionsSeeder;

function enableTrainingApiAccess(): void
{
    foreach ([
        ['code' => 'mobile_app_access', 'item_type' => 'feature', 'parent_module_code' => null],
        ['code' => 'personal_management', 'item_type' => 'module', 'parent_module_code' => null],
        ['code' => 'training_management', 'item_type' => 'feature', 'parent_module_code' => 'personal_management'],
    ] as $module) {
        InstalledModule::query()->updateOrInsert(
            ['code' => $module['code']],
            [
                'name' => $module['code'],
                'item_type' => $module['item_type'],
                'parent_module_code' => $module['parent_module_code'],
                'is_enabled' => true,
            ]
        );
    }

    app(ModuleAccessService::class)->clearCache();
}

beforeEach(function () {
    createTenant();
    enableTrainingApiAccess();
    $this->seed(TrainingManagementRolesAndPermissionsSeeder::class);

    $this->traineeEmployee = Employee::factory()->create();
    $this->traineeUser = User::factory()->create([
        'employee_id' => $this->traineeEmployee->id,
        'is_active' => true,
    ]);
    $this->traineeEmployee->update(['user_id' => $this->traineeUser->id]);
    $this->traineeUser->assignRole('Trainee');
    $this->traineeToken = $this->traineeUser->createToken('Test Device')->plainTextToken;

    $this->trainerEmployee = Employee::factory()->create();
    $this->trainerUser = User::factory()->create([
        'employee_id' => $this->trainerEmployee->id,
        'is_active' => true,
    ]);
    $this->trainerEmployee->update(['user_id' => $this->trainerUser->id]);
    $this->trainerUser->givePermissionTo('confirm_learning_record');
    $this->trainerToken = $this->trainerUser->createToken('Test Device')->plainTextToken;

    $this->contentType = TrainingContentType::factory()->create([
        'is_active' => true,
        'measurement_unit' => 'hours',
    ]);

    $this->assignment = TrainingAssignment::factory()->active()->create([
        'employee_id' => $this->traineeEmployee->id,
    ]);

    $this->contentItem = TrainingAssignmentContentItem::create([
        'training_assignment_id' => $this->assignment->id,
        'training_content_type_id' => $this->contentType->id,
        'required_repetitions' => 2,
        'completed_repetitions' => 0,
    ]);

    $division = OperationalDivision::create([
        'name' => 'Training Division',
        'code' => 'TRN-DIV-API',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $division->id,
        'name' => 'Test Deployment Location',
        'code' => 'DL-API',
    ]);

    $this->route = TrainingRoute::create(['name' => 'Test Route', 'code' => 'TR1', 'is_active' => true]);
    $this->sectionA = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt A',
        'code' => 'A',
        'sequence' => 1,
    ]);
    $this->sectionB = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt B',
        'code' => 'B',
        'sequence' => 2,
    ]);
    $this->learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $this->routeItemA = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'training_route_section_id' => $this->sectionA->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 2,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => true,
    ]);
    $this->routeItemB = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'training_route_section_id' => $this->sectionB->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 3,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => false,
    ]);
});

function authHeaders(string $token): array
{
    return ['Authorization' => 'Bearer '.$token];
}

it('blocks the training API when the training_management feature is disabled', function () {
    InstalledModule::where('code', 'training_management')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    $response = $this->withHeaders(authHeaders($this->traineeToken))->getJson('/api/v1/training/context');

    $response->assertStatus(403)->assertJson(['code' => 'MODULE_DISABLED']);
});

it('reports the trainee role flag via the context endpoint', function () {
    $this->withHeaders(authHeaders($this->traineeToken))
        ->getJson('/api/v1/training/context')
        ->assertOk()
        ->assertJson(['is_trainee' => true, 'is_trainer' => false]);
});

it('reports the trainer role flag via the context endpoint', function () {
    $this->withHeaders(authHeaders($this->trainerToken))
        ->getJson('/api/v1/training/context')
        ->assertOk()
        ->assertJson(['is_trainee' => false, 'is_trainer' => true]);
});

it('creates a pending content learning record for an internal trainer without incrementing completion', function () {
    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->postJson('/api/v1/training/content-records', [
            'training_assignment_id' => $this->assignment->id,
            'training_assignment_content_item_id' => $this->contentItem->id,
            'completed_date' => now()->toDateString(),
            'duration_value' => 2.5,
            'trainer_employee_id' => $this->trainerEmployee->id,
        ]);

    $response->assertCreated()->assertJsonPath('data.status', 'pending_confirmation');
    expect($this->contentItem->fresh()->completed_repetitions)->toBe(0);
});

it('auto-confirms a content learning record for an external trainer and increments completion', function () {
    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->postJson('/api/v1/training/content-records', [
            'training_assignment_id' => $this->assignment->id,
            'training_assignment_content_item_id' => $this->contentItem->id,
            'completed_date' => now()->toDateString(),
            'duration_value' => 2.5,
            'external_trainer_name' => 'Max Mustermann',
            'external_trainer_company' => 'Extern GmbH',
        ]);

    $response->assertCreated()->assertJsonPath('data.status', 'confirmed');
    expect($this->contentItem->fresh()->completed_repetitions)->toBe(1);
});

it('rejects a training assignment that does not belong to the requesting trainee', function () {
    $otherAssignment = TrainingAssignment::factory()->active()->create();

    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->postJson('/api/v1/training/content-records', [
            'training_assignment_id' => $otherAssignment->id,
            'training_assignment_content_item_id' => $this->contentItem->id,
            'completed_date' => now()->toDateString(),
            'external_trainer_name' => 'Max Mustermann',
        ]);

    $response->assertForbidden();
});

it('lets the assigned trainer confirm a pending record, incrementing completion', function () {
    $record = TrainingContentLearningRecord::create([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_content_item_id' => $this->contentItem->id,
        'trainee_employee_id' => $this->traineeEmployee->id,
        'trainer_employee_id' => $this->trainerEmployee->id,
        'completed_date' => now()->toDateString(),
        'status' => 'pending_confirmation',
    ]);

    $response = $this->withHeaders(authHeaders($this->trainerToken))
        ->postJson("/api/v1/training/content-records/{$record->id}/confirm");

    $response->assertOk()->assertJsonPath('data.status', 'confirmed');
    expect($this->contentItem->fresh()->completed_repetitions)->toBe(1);
});

it('forbids an employee other than the assigned trainer from confirming a record', function () {
    $record = TrainingContentLearningRecord::create([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_content_item_id' => $this->contentItem->id,
        'trainee_employee_id' => $this->traineeEmployee->id,
        'trainer_employee_id' => $this->trainerEmployee->id,
        'completed_date' => now()->toDateString(),
        'status' => 'pending_confirmation',
    ]);

    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->postJson("/api/v1/training/content-records/{$record->id}/confirm");

    $response->assertForbidden();
});

it('persists the rejection reason when the trainer rejects a record (regression for silently-dropped reason)', function () {
    $record = TrainingContentLearningRecord::create([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_content_item_id' => $this->contentItem->id,
        'trainee_employee_id' => $this->traineeEmployee->id,
        'trainer_employee_id' => $this->trainerEmployee->id,
        'completed_date' => now()->toDateString(),
        'status' => 'pending_confirmation',
    ]);

    $response = $this->withHeaders(authHeaders($this->trainerToken))
        ->postJson("/api/v1/training/content-records/{$record->id}/reject", [
            'reason' => 'Nicht plausibel, bitte erneut erfassen.',
        ]);

    $response->assertOk()->assertJsonPath('data.status', 'rejected');
    expect($record->fresh()->rejection_reason)->toBe('Nicht plausibel, bitte erneut erfassen.');
});

it('creates one route/location learning record per selected cell in a single request', function () {
    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->postJson('/api/v1/training/route-location-records', [
            'training_assignment_id' => $this->assignment->id,
            'completed_date' => now()->toDateString(),
            'external_trainer_name' => 'Externe Ausbilderin',
            'items' => [
                ['training_assignment_route_location_item_id' => $this->routeItemA->id, 'train_number' => 'RE 123'],
                ['training_assignment_route_location_item_id' => $this->routeItemB->id, 'train_number' => 'RE 123'],
            ],
        ]);

    $response->assertCreated();
    expect($response->json('data'))->toHaveCount(2);
    expect($this->routeItemA->fresh()->completed_repetitions_outbound)->toBe(1);
    expect($this->routeItemB->fresh()->completed_repetitions_outbound)->toBe(1);
});

it('returns a route_location_matrix whose columns have independent outbound/return slot counts matching required_repetitions', function () {
    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->getJson("/api/v1/training/assignments/{$this->assignment->id}/progress");

    $response->assertOk();
    $matrix = $response->json('data.route_location_matrix');

    expect($matrix)->toHaveCount(1);
    // sectionA: required=2, applies_to_return_trip=true -> 2 outbound + 2 return = 4.
    // sectionB: required=3, applies_to_return_trip=false -> 3 outbound + 0 return = 3.
    expect($matrix[0]['total_required'])->toBe(7);

    $sections = collect($matrix[0]['learning_unit_types'][0]['sections'])->keyBy('section_id');

    expect($sections[$this->sectionA->id]['outbound_slots'])->toHaveCount(2);
    expect($sections[$this->sectionA->id]['return_slots'])->toHaveCount(2);
    expect($sections[$this->sectionA->id]['applies_to_return_trip'])->toBeTrue();

    expect($sections[$this->sectionB->id]['outbound_slots'])->toHaveCount(3);
    expect($sections[$this->sectionB->id]['return_slots'])->toHaveCount(0);
    expect($sections[$this->sectionB->id]['applies_to_return_trip'])->toBeFalse();
});

it('places a confirmed return-trip record in return_slots, not outbound_slots', function () {
    $this->service = app(LearningRecordService::class);
    $this->service->createRouteLocationLearningRecord([
        'training_assignment_id' => $this->assignment->id,
        'training_assignment_route_location_item_id' => $this->routeItemA->id,
        'trainee_employee_id' => $this->traineeEmployee->id,
        'completed_date' => now()->toDateString(),
        'is_return_trip' => true,
        'external_trainer_name' => 'Externe Ausbilderin',
    ]);

    $response = $this->withHeaders(authHeaders($this->traineeToken))
        ->getJson("/api/v1/training/assignments/{$this->assignment->id}/progress");

    $matrix = $response->json('data.route_location_matrix');
    $sectionA = collect($matrix[0]['learning_unit_types'][0]['sections'])->firstWhere('section_id', $this->sectionA->id);

    expect(collect($sectionA['outbound_slots'])->pluck('record')->filter()->count())->toBe(0);
    expect(collect($sectionA['return_slots'])->pluck('record')->filter()->count())->toBe(1);
    expect($sectionA['return_slots'][0]['record']['is_return_trip'])->toBeTrue();
});
