<?php

use App\Filament\Admin\Pages\InfFahrzeitberechnungPage;
use App\Models\InfVehicleType;
use App\Services\InfFahrzeitberechnungService;
use Livewire\Livewire;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The page template reads the chart payload of the last calculation from the component. A missing
 * property made the re-render after "Calculate" fail with a Livewire PropertyNotFoundException.
 */
beforeEach(function () {
    Fx::enableTimetable();
    $this->actingAs(Fx::admin());
});

it('renders the result after calculating', function () {
    $line = Fx::line();
    $a = Fx::element($line, 'operational_point', 1.0, 'FA', 'Bf Anfang');
    $b = Fx::element($line, 'operational_point', 9.0, 'FB', 'Bf Ende');
    $vehicle = InfVehicleType::create([
        'code' => 'VT-'.uniqid(), 'name' => 'Test Vehicle', 'mass_t' => 68.0, 'rotating_mass_factor_percent' => 8.0,
        'max_speed_kmh' => 120, 'davis_a' => 1.0, 'davis_b' => 0.01, 'davis_c' => 0.0002,
        'service_brake_deceleration_mss' => 0.6,
        'traction_curve_data' => [['v_kmh' => 0, 'f_kn' => 90.0], ['v_kmh' => 120, 'f_kn' => 20.0]],
        'is_active' => true,
    ]);

    $service = Mockery::mock(InfFahrzeitberechnungService::class);
    $service->shouldReceive('calculate')->andReturn([
        'summary' => ['total_distance_km' => 8.0, 'total_net_min' => 6, 'total_min' => 7, 'max_speed_kmh' => 100],
        'speed_elements' => [],
    ]);
    $service->shouldReceive('buildChartData')->andReturn(['distance' => [1.0, 9.0], 'speed' => [0, 100]]);
    $service->shouldReceive('buildSegmentTable')->andReturn([]);
    app()->instance(InfFahrzeitberechnungService::class, $service);

    Livewire::test(InfFahrzeitberechnungPage::class)
        ->set('lineId', $line->id)
        ->set('fromElementId', $a->id)
        ->set('toElementId', $b->id)
        ->set('vehicleTypeId', $vehicle->id)
        ->call('calculate')
        ->assertHasNoErrors()
        ->assertSet('hasResult', true)
        ->assertSet('chartData', ['distance' => [1.0, 9.0], 'speed' => [0, 100]])
        ->assertSet('errorMessage', null);
});
