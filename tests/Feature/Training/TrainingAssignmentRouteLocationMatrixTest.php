<?php

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Livewire\TrainingAssignmentRouteLocationMatrix;
use App\Models\DeploymentLocation;
use App\Models\DeploymentLocationRouteRequirement;
use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\InstalledModule;
use App\Models\LearningUnitType;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\RouteLocationLearningRequirement;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteSection;
use App\Services\ModuleAccessService;
use App\Services\TrainingAssignmentService;
use Livewire\Livewire;

function enableTrainingManagementForMatrixTest(): void
{
    InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => true]
    );
    InstalledModule::query()->updateOrInsert(
        ['code' => 'training_management'],
        ['name' => 'Ausbildungsmanagement', 'item_type' => 'feature', 'parent_module_code' => 'personal_management', 'is_enabled' => true]
    );
    app(ModuleAccessService::class)->clearCache();
}

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser([]);
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'name' => 'Matrix Division',
        'code' => 'MTX-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $trainee = Employee::factory()->create(['operational_division_id' => $division->id]);
    $manager = Employee::factory()->create(['operational_division_id' => $division->id]);

    $this->assignment = TrainingAssignment::factory()->create([
        'employee_id' => $trainee->id,
        'training_manager_id' => $manager->id,
        'target_function_id' => EmployeeFunction::factory()->create()->id,
        'professional_experience_type_id' => ProfessionalExperienceType::factory()->create()->id,
        'status' => 'active',
    ]);

    $deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $division->id,
        'name' => 'Matrix Location',
        'code' => 'MTX-01',
        'is_active' => true,
    ]);

    $route = TrainingRoute::create(['name' => 'Matrix Route', 'code' => 'MTX-R1', 'is_active' => true]);
    $learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);

    $this->item = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $deploymentLocation->id,
        'training_route_id' => $route->id,
        'learning_unit_type_id' => $learningUnitType->id,
        'required_repetitions' => 2,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
        'applies_to_return_trip' => true,
    ]);

    $this->deploymentLocation = $deploymentLocation;
    $this->route = $route;
    $this->learningUnitType = $learningUnitType;
});

it('builds one overview row per direction when applies_to_return_trip is true', function () {
    Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->assertSet('overviewRows', function ($rows) {
            $keys = collect($rows)->pluck('direction')->sort()->values()->all();

            return $keys === ['outbound', 'return'];
        })
        ->assertSet('selectedRowKey', "route_{$this->item->training_route_id}:{$this->learningUnitType->id}:outbound");
});

it('does not build a return row when the item does not require return trips', function () {
    $this->item->update(['applies_to_return_trip' => false]);

    Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->assertSet('overviewRows', function ($rows) {
            return count($rows) === 1 && $rows[0]['direction'] === 'outbound';
        });
});

it('does not show a Hin/Rück direction suffix for location rows, only for route rows', function () {
    // The Hin/Rück suffix itself is only defined for the German locale - APP_LOCALE
    // defaults to 'en' (see .env.example), so make the locale this test is actually
    // about explicit rather than relying on whatever the app default happens to be.
    app()->setLocale('de');

    $location = TrainingLocation::create(['name' => 'Bahnhof Mitte', 'code' => 'BHF-MITTE', 'is_active' => true]);

    TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_location_id' => $location->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 2,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
    ]);

    $html = Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])->html();

    // Route row keeps the "— Hin" suffix (it has a return counterpart to distinguish from).
    expect($html)->toContain('— Hin');
    // Location row shows no direction suffix at all — Orte never have Hin/Rück.
    expect($html)->toContain('Bahnhof Mitte');

    $locationSection = substr($html, (int) strpos($html, 'Bahnhof Mitte'));
    $locationRowSnippet = substr($locationSection, 0, strpos($locationSection, '</button>') ?: 500);
    expect($locationRowSnippet)->not->toContain('— Hin')->not->toContain('— Rück');
});

it('does not list a row for an item with 0 required repetitions', function () {
    $this->item->update(['required_repetitions' => 0, 'applies_to_return_trip' => false]);

    Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->assertSet('overviewRows', []);
});

it('toggles empty slots within the selected row but ignores clicks on filled slots, and clears on row switch', function () {
    $outboundKey = "route_{$this->item->training_route_id}:{$this->learningUnitType->id}:outbound";
    $returnKey = "route_{$this->item->training_route_id}:{$this->learningUnitType->id}:return";

    $component = Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->call('selectRow', $outboundKey)
        ->call('toggleSlot', $this->item->id, 0)
        ->assertSet('selectedSlots', ["{$this->item->id}:0" => true]);

    // Toggling again deselects it.
    $component->call('toggleSlot', $this->item->id, 0)
        ->assertSet('selectedSlots', []);

    // Selecting a slot, then switching rows clears the selection (it's scoped to one row).
    $component->call('toggleSlot', $this->item->id, 0)
        ->assertSet('selectedSlots', ["{$this->item->id}:0" => true])
        ->call('selectRow', $returnKey)
        ->assertSet('selectedSlots', []);
});

it('creates a learning record with the correct direction based on the selected row', function () {
    $this->tenant->update(['setup_completed' => true]);
    enableTrainingManagementForMatrixTest();

    $returnKey = "route_{$this->item->training_route_id}:{$this->learningUnitType->id}:return";

    Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->call('selectRow', $returnKey)
        ->call('toggleSlot', $this->item->id, 0)
        ->mountAction('recordLearning')
        ->setActionData([
            'completed_date' => now()->toDateString(),
            'trainer_type' => 'external',
            'external_trainer_name' => 'Externer Ausbilder',
            'external_trainer_signature' => 'data:image/png;base64,fake-signature-data',
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $this->item->refresh();

    expect($this->item->completed_repetitions_outbound)->toBe(0)
        ->and($this->item->completed_repetitions_return)->toBe(1)
        ->and($this->item->learningRecords()->count())->toBe(1);

    expect($this->item->learningRecords()->first()->is_return_trip)->toBeTrue();
});

it('creates one learning record per selected slot when multiple sections are selected in one submission', function () {
    $this->tenant->update(['setup_completed' => true]);
    enableTrainingManagementForMatrixTest();

    $sectionA = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt A',
        'code' => 'A',
        'sequence' => 1,
    ]);
    $sectionB = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt B',
        'code' => 'B',
        'sequence' => 2,
    ]);

    $itemA = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'training_route_section_id' => $sectionA->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 1,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
    ]);
    $itemB = TrainingAssignmentRouteLocationItem::create([
        'training_assignment_id' => $this->assignment->id,
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'training_route_section_id' => $sectionB->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 1,
        'completed_repetitions_outbound' => 0,
        'completed_repetitions_return' => 0,
    ]);

    $outboundKey = "route_{$this->route->id}:{$this->learningUnitType->id}:outbound";

    Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->call('selectRow', $outboundKey)
        ->call('toggleSlot', $itemA->id, 0)
        ->call('toggleSlot', $itemB->id, 0)
        ->mountAction('recordLearning')
        ->setActionData([
            'completed_date' => now()->toDateString(),
            'trainer_type' => 'external',
            'external_trainer_name' => 'Externer Ausbilder',
            'external_trainer_signature' => 'data:image/png;base64,fake-signature-data',
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($itemA->fresh()->completed_repetitions_outbound)->toBe(1)
        ->and($itemB->fresh()->completed_repetitions_outbound)->toBe(1);
});

it('orders sections ascending for outbound and reversed for return', function () {
    $sectionA = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt A',
        'code' => 'A',
        'sequence' => 1,
    ]);
    $sectionB = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt B',
        'code' => 'B',
        'sequence' => 2,
    ]);
    $sectionC = TrainingRouteSection::create([
        'training_route_id' => $this->route->id,
        'name' => 'Abschnitt C',
        'code' => 'C',
        'sequence' => 3,
    ]);

    // Replace the default beforeEach item with one per section, all requiring return trips.
    $this->item->delete();

    foreach ([$sectionA, $sectionB, $sectionC] as $section) {
        TrainingAssignmentRouteLocationItem::create([
            'training_assignment_id' => $this->assignment->id,
            'deployment_location_id' => $this->deploymentLocation->id,
            'training_route_id' => $this->route->id,
            'training_route_section_id' => $section->id,
            'learning_unit_type_id' => $this->learningUnitType->id,
            'required_repetitions' => 1,
            'completed_repetitions_outbound' => 0,
            'completed_repetitions_return' => 0,
            'applies_to_return_trip' => true,
        ]);
    }

    $outboundKey = "route_{$this->route->id}:{$this->learningUnitType->id}:outbound";
    $returnKey = "route_{$this->route->id}:{$this->learningUnitType->id}:return";

    $component = Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->call('selectRow', $outboundKey);

    expect(collect($component->instance()->getSelectedRowSections())->pluck('section_name')->all())
        ->toBe(['Abschnitt A', 'Abschnitt B', 'Abschnitt C']);

    $component->call('selectRow', $returnKey);

    expect(collect($component->instance()->getSelectedRowSections())->pluck('section_name')->all())
        ->toBe(['Abschnitt C', 'Abschnitt B', 'Abschnitt A']);
});

it('shows real Abschnitt columns for an auto-filled route with sections (end-to-end regression for the reported bug)', function () {
    $this->item->delete();

    $sectionA = TrainingRouteSection::create(['training_route_id' => $this->route->id, 'name' => 'Abschnitt A', 'code' => 'A', 'sequence' => 1]);
    $sectionB = TrainingRouteSection::create(['training_route_id' => $this->route->id, 'name' => 'Abschnitt B', 'code' => 'B', 'sequence' => 2]);

    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'professional_experience_type_id' => $this->assignment->professional_experience_type_id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 2,
    ]);

    app(TrainingAssignmentService::class)->addDeploymentLocations($this->assignment, [$this->deploymentLocation->id]);

    $outboundKey = "route_{$this->route->id}:{$this->learningUnitType->id}:outbound";

    $component = Livewire::test(TrainingAssignmentRouteLocationMatrix::class, ['trainingAssignmentId' => $this->assignment->id])
        ->call('selectRow', $outboundKey);

    $sectionNames = collect($component->instance()->getSelectedRowSections())->pluck('section_name')->all();

    expect($sectionNames)->toBe(['Abschnitt A', 'Abschnitt B']);
});

it('renders the assignment view page with the matrix component without error', function () {
    $this->tenant->update(['setup_completed' => true]);
    enableTrainingManagementForMatrixTest();

    $admin = createUser([
        'user_type' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($admin);

    $url = TrainingAssignmentResource::getUrl('view', ['record' => $this->assignment]);

    $this->get($url)->assertSuccessful();
});
