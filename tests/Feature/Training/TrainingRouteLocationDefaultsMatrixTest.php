<?php

use App\Livewire\TrainingRouteLocationDefaultsMatrix;
use App\Models\LearningUnitType;
use App\Models\ProfessionalExperienceType;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteLocationDefaultLearningRequirement;
use Livewire\Livewire;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);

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

it('creates a default learning requirement for a route including return trip', function () {
    Livewire::test(TrainingRouteLocationDefaultsMatrix::class, ['trainingRouteId' => $this->route->id])
        ->set("values.{$this->learningUnitType->id}.{$this->experienceType->id}.repetitions", 3)
        ->set("values.{$this->learningUnitType->id}.{$this->experienceType->id}.return_trip", true)
        ->call('save');

    $default = TrainingRouteLocationDefaultLearningRequirement::where('training_route_id', $this->route->id)->first();

    expect($default)->not->toBeNull()
        ->and($default->default_repetitions)->toBe(3)
        ->and($default->default_return_trip)->toBeTrue();
});

it('creates a default learning requirement for a location without return trip', function () {
    Livewire::test(TrainingRouteLocationDefaultsMatrix::class, ['trainingLocationId' => $this->location->id])
        ->set("values.{$this->learningUnitType->id}.{$this->experienceType->id}.repetitions", 2)
        ->call('save');

    $default = TrainingRouteLocationDefaultLearningRequirement::where('training_location_id', $this->location->id)->first();

    expect($default)->not->toBeNull()
        ->and($default->default_repetitions)->toBe(2)
        ->and($default->default_return_trip)->toBeFalse();
});

it('removes the default when the value is cleared', function () {
    TrainingRouteLocationDefaultLearningRequirement::create([
        'training_route_id' => $this->route->id,
        'learning_unit_type_id' => $this->learningUnitType->id,
        'professional_experience_type_id' => $this->experienceType->id,
        'default_repetitions' => 4,
    ]);

    Livewire::test(TrainingRouteLocationDefaultsMatrix::class, ['trainingRouteId' => $this->route->id])
        ->set("values.{$this->learningUnitType->id}.{$this->experienceType->id}.repetitions", '')
        ->call('save');

    expect(TrainingRouteLocationDefaultLearningRequirement::count())->toBe(0);
});
