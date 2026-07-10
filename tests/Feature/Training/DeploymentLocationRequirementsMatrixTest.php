<?php

use App\Livewire\DeploymentLocationRequirementsMatrix;
use App\Models\DeploymentLocation;
use App\Models\DeploymentLocationRouteRequirement;
use App\Models\LearningUnitType;
use App\Models\OperationalDivision;
use App\Models\ProfessionalExperienceType;
use App\Models\RouteLocationLearningRequirement;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteLocationDefaultLearningRequirement;
use Livewire\Livewire;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'name' => 'Test Division',
        'code' => 'TST-DIV',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $this->deploymentLocation = DeploymentLocation::create([
        'operational_division_id' => $division->id,
        'name' => 'Betriebsstelle Nord',
        'code' => 'BS-NORD',
        'is_active' => true,
    ]);

    $this->route = TrainingRoute::create([
        'name' => 'Strecke Nord-Süd',
        'code' => 'NS-1',
        'is_active' => true,
    ]);

    $this->location = TrainingLocation::create([
        'name' => 'Bahnhof Mitte',
        'code' => 'BF-MITTE',
        'is_active' => true,
    ]);

    $this->learningUnitType = LearningUnitType::factory()->create(['is_active' => true]);
    $this->experienceType = ProfessionalExperienceType::factory()->create(['is_active' => true]);
});

it('creates a route requirement and its learning requirement when a matrix cell is filled', function () {
    Livewire::test(DeploymentLocationRequirementsMatrix::class, ['deploymentLocationId' => $this->deploymentLocation->id])
        ->set("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions", 3)
        ->set("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.return_trip", true)
        ->call('save');

    $routeRequirement = DeploymentLocationRouteRequirement::where('deployment_location_id', $this->deploymentLocation->id)
        ->where('training_route_id', $this->route->id)
        ->where('professional_experience_type_id', $this->experienceType->id)
        ->first();

    expect($routeRequirement)->not->toBeNull();

    $learningRequirement = $routeRequirement->learningRequirements()->first();

    expect($learningRequirement)->not->toBeNull()
        ->and($learningRequirement->learning_unit_type_id)->toBe($this->learningUnitType->id)
        ->and($learningRequirement->required_repetitions)->toBe(3)
        ->and($learningRequirement->applies_to_return_trip)->toBeTrue();
});

it('supports training locations without a return trip flag', function () {
    Livewire::test(DeploymentLocationRequirementsMatrix::class, ['deploymentLocationId' => $this->deploymentLocation->id])
        ->set("values.location_{$this->location->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions", 2)
        ->call('save');

    $routeRequirement = DeploymentLocationRouteRequirement::where('deployment_location_id', $this->deploymentLocation->id)
        ->where('training_location_id', $this->location->id)
        ->first();

    expect($routeRequirement)->not->toBeNull();

    $learningRequirement = $routeRequirement->learningRequirements()->first();

    expect($learningRequirement->required_repetitions)->toBe(2)
        ->and($learningRequirement->applies_to_return_trip)->toBeFalse();
});

it('removes the route requirement and its learning requirements once every cell in the row is cleared', function () {
    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 4,
    ]);

    Livewire::test(DeploymentLocationRequirementsMatrix::class, ['deploymentLocationId' => $this->deploymentLocation->id])
        ->set("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions", '')
        ->call('save');

    expect(DeploymentLocationRouteRequirement::find($routeRequirement->id))->toBeNull()
        ->and(RouteLocationLearningRequirement::count())->toBe(0);
});

it('pre-fills the matrix from existing requirements on mount', function () {
    $routeRequirement = DeploymentLocationRouteRequirement::create([
        'deployment_location_id' => $this->deploymentLocation->id,
        'training_route_id' => $this->route->id,
        'professional_experience_type_id' => $this->experienceType->id,
    ]);

    RouteLocationLearningRequirement::create([
        'deployment_location_route_requirement_id' => $routeRequirement->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'required_repetitions' => 5,
        'applies_to_return_trip' => true,
    ]);

    Livewire::test(DeploymentLocationRequirementsMatrix::class, ['deploymentLocationId' => $this->deploymentLocation->id])
        ->assertSet(
            "values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions",
            5
        )
        ->assertSet(
            "values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.return_trip",
            true
        );
});

it('does not auto-apply route/location defaults, but applyDefaults fills only empty cells', function () {
    TrainingRouteLocationDefaultLearningRequirement::create([
        'training_route_id' => $this->route->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'default_repetitions' => 3,
        'default_return_trip' => true,
    ]);

    $secondExperienceType = ProfessionalExperienceType::factory()->create(['is_active' => true]);

    TrainingRouteLocationDefaultLearningRequirement::create([
        'training_route_id' => $this->route->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'professional_experience_type_id' => $secondExperienceType->id,
        'default_repetitions' => 9,
    ]);

    $component = Livewire::test(DeploymentLocationRequirementsMatrix::class, ['deploymentLocationId' => $this->deploymentLocation->id]);

    // Defaults exist but must not be pre-bound as real values until explicitly applied.
    $component->assertSet("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions", null);

    // The admin already typed something for the second experience type — that must survive.
    $component->set("values.route_{$this->route->id}.{$secondExperienceType->id}.{$this->learningUnitType->id}.repetitions", 1);

    $component->call('applyDefaults')
        ->assertSet("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.repetitions", 3)
        ->assertSet("values.route_{$this->route->id}.{$this->experienceType->id}.{$this->learningUnitType->id}.return_trip", true)
        ->assertSet("values.route_{$this->route->id}.{$secondExperienceType->id}.{$this->learningUnitType->id}.repetitions", 1);
});
