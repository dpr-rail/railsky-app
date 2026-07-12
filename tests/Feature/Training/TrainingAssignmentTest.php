<?php

use App\Models\DeploymentLocation;
use App\Models\DeploymentLocationRouteRequirement;
use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\LearningUnitType;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\RouteLocationLearningRequirement;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingContentRequirement;
use App\Models\TrainingContentType;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteSection;
use App\Services\TrainingAssignmentService;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
    $this->service = app(TrainingAssignmentService::class);

    $this->division = OperationalDivision::create([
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

    $this->targetFunction = EmployeeFunction::factory()->create();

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

it('auto-fills route/location items from nested learning requirements for the deployment location', function () {
    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Süd',
        'code' => 'BS-SUED',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke Ost-West',
        'code' => 'OW-1',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 4,
        'applies_to_return_trip' => true,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
        'deployment_location_ids' => [$deploymentLocation->id],
    ]);

    expect($assignment->routeLocationItems)->toHaveCount(1);

    $item = $assignment->routeLocationItems->first();

    expect($item->training_route_id)->toBe($route->id)
        ->and($item->learning_unit_type_id)->toBe($learningUnitType->id)
        ->and($item->required_repetitions)->toBe(4)
        ->and($item->applies_to_return_trip)->toBeTrue();
});

it('merges overlapping requirements from multiple deployment locations instead of summing them', function () {
    $locationA = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle A',
        'code' => 'BS-A',
        'is_active' => true,
    ]);

    $locationB = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle B',
        'code' => 'BS-B',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke Gemeinsam',
        'code' => 'GEM-1',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $reqA = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $locationA->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);
    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $reqA->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 3,
        'applies_to_return_trip' => false,
    ]);

    $reqB = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $locationB->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);
    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $reqB->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 5,
        'applies_to_return_trip' => true,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
        'deployment_location_ids' => [$locationA->id, $locationB->id],
    ]);

    expect($assignment->routeLocationItems)->toHaveCount(1);

    $item = $assignment->routeLocationItems->first();

    expect($item->required_repetitions)->toBe(5)
        ->and($item->applies_to_return_trip)->toBeTrue();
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

it('removes a route/location item with justification and records the reason on the assignment', function () {
    $assignment = TrainingAssignment::factory()->create([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle West',
        'code' => 'BS-WEST',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $item = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_location_id' => TrainingLocation::create([
            'name' => 'Bahnhof West',
            'code' => 'BF-WEST',
            'is_active' => true,
        ])->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 2,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
    ]);

    $justification = 'Einsatzstelle wird nicht mehr benötigt, Mitarbeiter wechselt Zuständigkeit';

    $this->service->modifyAssignmentItems($assignment, [
        'remove_route_location_item_ids' => [$item->id],
    ], $justification);

    expect(TrainingAssignmentRouteLocationItem::find($item->id))->toBeNull();

    $assignment->refresh();
    expect($assignment->justification_for_reduction)->toBe($justification);
});

it('renders the edit page with the route/location items relation manager without error', function () {
    $assignment = TrainingAssignment::factory()->create([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Ost',
        'code' => 'BS-OST',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke Prüfung',
        'code' => 'PRF-1',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 3,
    ]);

    TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 3,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
    ]);

    $this->tenant->update(['setup_completed' => true]);

    \App\Models\InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => true]
    );
    \App\Models\InstalledModule::query()->updateOrInsert(
        ['code' => 'training_management'],
        ['name' => 'Ausbildungsmanagement', 'item_type' => 'feature', 'parent_module_code' => 'personal_management', 'is_enabled' => true]
    );
    app(\App\Services\ModuleAccessService::class)->clearCache();

    $admin = createUser([
        'tenant_id' => $this->tenant->id,
        'user_type' => 'tenant_admin',
        'is_active' => true,
    ]);
    $this->actingAs($admin);

    $url = \App\Filament\Admin\Resources\TrainingAssignmentResource::getUrl('edit', ['record' => $assignment]).'?relation=1';

    $this->get($url)->assertSuccessful();
});

it('renders the plain edit page with the Deployment Locations section (no longer hidden)', function () {
    $assignment = TrainingAssignment::factory()->create([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    $this->tenant->update(['setup_completed' => true]);

    \App\Models\InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => true]
    );
    \App\Models\InstalledModule::query()->updateOrInsert(
        ['code' => 'training_management'],
        ['name' => 'Ausbildungsmanagement', 'item_type' => 'feature', 'parent_module_code' => 'personal_management', 'is_enabled' => true]
    );
    app(\App\Services\ModuleAccessService::class)->clearCache();

    $admin = createUser([
        'tenant_id' => $this->tenant->id,
        'user_type' => 'tenant_admin',
        'is_active' => true,
    ]);
    $this->actingAs($admin);

    $response = $this->get(\App\Filament\Admin\Resources\TrainingAssignmentResource::getUrl('edit', ['record' => $assignment]));

    $response->assertSuccessful();
    $response->assertSee(__('railsky.training.labels.deployment_locations'));
});

it('adds a new deployment location to an existing assignment, merging without duplicating', function () {
    $assignment = TrainingAssignment::factory()->create([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    $locationA = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Alt',
        'code' => 'BS-ALT',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke Gemeinsam 2',
        'code' => 'GEM-2',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $assignment->id,
        'deployment_location_id' => $locationA->id,
        'training_route_id' => $route->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 2,
        'completed_repetitions_outbound' => 1,
        'completed_repetitions_return' => 0,
    ]);

    $locationB = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Neu',
        'code' => 'BS-NEU',
        'is_active' => true,
    ]);

    $reqB = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $locationB->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);
    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $reqB->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 5,
        'applies_to_return_trip' => true,
    ]);

    $this->service->addDeploymentLocations($assignment, [$locationB->id]);

    $assignment->refresh();

    expect($assignment->routeLocationItems)->toHaveCount(1);

    $item = $assignment->routeLocationItems->first();

    expect($item->required_repetitions)->toBe(5)
        ->and($item->applies_to_return_trip)->toBeTrue()
        ->and($item->completed_repetitions_outbound)->toBe(1);
});

it('auto-fills one assignment item per section when the route has sections, inheriting the route-level requirement', function () {
    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Abschnitte',
        'code' => 'BS-SEC',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke mit drei Abschnitten',
        'code' => 'SEC-3',
        'is_active' => true,
    ]);

    $sectionA = TrainingRouteSection::create(['training_route_id' => $route->id, 'name' => 'Abschnitt A', 'code' => 'A', 'sequence' => 1]);
    $sectionB = TrainingRouteSection::create(['training_route_id' => $route->id, 'name' => 'Abschnitt B', 'code' => 'B', 'sequence' => 2]);
    $sectionC = TrainingRouteSection::create(['training_route_id' => $route->id, 'name' => 'Abschnitt C', 'code' => 'C', 'sequence' => 3]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 2,
        'applies_to_return_trip' => true,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
        'deployment_location_ids' => [$deploymentLocation->id],
    ]);

    expect($assignment->routeLocationItems)->toHaveCount(3);

    $sectionIds = $assignment->routeLocationItems->pluck('training_route_section_id')->sort()->values()->all();
    expect($sectionIds)->toBe(collect([$sectionA->id, $sectionB->id, $sectionC->id])->sort()->values()->all());

    foreach ($assignment->routeLocationItems as $item) {
        expect($item->required_repetitions)->toBe(2)
            ->and($item->applies_to_return_trip)->toBeTrue()
            ->and($item->training_route_id)->toBe($route->id);
    }
});

it('auto-fills a single whole-route item (no section) when the route has no sections defined', function () {
    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Ohne Abschnitte',
        'code' => 'BS-NOSEC',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create([
        'name' => 'Strecke ohne Abschnitte',
        'code' => 'NOSEC-1',
        'is_active' => true,
    ]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 3,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
        'deployment_location_ids' => [$deploymentLocation->id],
    ]);

    expect($assignment->routeLocationItems)->toHaveCount(1);
    expect($assignment->routeLocationItems->first()->training_route_section_id)->toBeNull();
});

it('bumps up each section item independently when a second deployment location demands more', function () {
    $deploymentLocationA = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Sec A',
        'code' => 'BS-SECA',
        'is_active' => true,
    ]);
    $deploymentLocationB = DeploymentLocation::create([
        'operational_division_id' => $this->division->id,
        'name' => 'Betriebsstelle Sec B',
        'code' => 'BS-SECB',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create(['name' => 'Strecke Bump', 'code' => 'BUMP-1', 'is_active' => true]);
    $sectionA = TrainingRouteSection::create(['training_route_id' => $route->id, 'name' => 'Abschnitt A', 'code' => 'A', 'sequence' => 1]);
    $sectionB = TrainingRouteSection::create(['training_route_id' => $route->id, 'name' => 'Abschnitt B', 'code' => 'B', 'sequence' => 2]);

    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $reqA = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocationA->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);
    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $reqA->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 1,
    ]);

    $assignment = $this->service->createAssignment([
        'employee_id' => $this->trainee->id,
        'target_function_id' => $this->targetFunction->id,
        'training_manager_id' => $this->trainingManager->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'start_date' => now()->toDateString(),
        'deployment_location_ids' => [$deploymentLocationA->id],
    ]);

    expect($assignment->routeLocationItems)->toHaveCount(2);

    $reqB = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $deploymentLocationB->id,
        'training_route_id' => $route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);
    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $reqB->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 4,
    ]);

    $this->service->addDeploymentLocations($assignment, [$deploymentLocationB->id]);

    $assignment->refresh();

    // Still exactly 2 items (one per section) — bumped up, not duplicated.
    expect($assignment->routeLocationItems)->toHaveCount(2);

    foreach ($assignment->routeLocationItems as $item) {
        expect($item->required_repetitions)->toBe(4)
            ->and($item->training_route_section_id)->toBeIn([$sectionA->id, $sectionB->id]);
    }
});
