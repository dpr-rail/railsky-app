<?php

use App\Models\InfVehicleType;
use App\Services\InfPhysicsEngineService;

// ─── Helper: create a minimal vehicle type instance (no DB) ───────────────

function makeVehicle(array $overrides = []): InfVehicleType
{
    $v = new InfVehicleType;
    $v->mass_t = $overrides['mass_t'] ?? 68.0;
    $v->rotating_mass_factor_percent = $overrides['rotating_mass_factor_percent'] ?? 8.0;
    $v->max_speed_kmh = $overrides['max_speed_kmh'] ?? 120;
    $v->power_kw = $overrides['power_kw'] ?? null;
    $v->davis_a = $overrides['davis_a'] ?? 0.0;
    $v->davis_b = $overrides['davis_b'] ?? 0.0;
    $v->davis_c = $overrides['davis_c'] ?? 0.0;
    $v->service_brake_deceleration_mss = $overrides['service_brake_deceleration_mss'] ?? 0.78;
    $v->traction_curve_data = $overrides['traction_curve_data'] ?? [
        ['v_kmh' => 0,   'f_kn' => 90.0],
        ['v_kmh' => 60,  'f_kn' => 57.0],
        ['v_kmh' => 120, 'f_kn' => 22.0],
    ];

    return $v;
}

// ─── Resistance formulas ────────────────────────────────────────────────────

it('curve resistance is zero for infinite radius', function () {
    $engine = new InfPhysicsEngineService;
    // radius = 0 means no curve configured, function returns 0
    expect($engine->curveResistanceKn(100.0, 0))->toBe(0.0);
});

it('curve resistance decreases as radius increases (Sauthoff)', function () {
    $engine = new InfPhysicsEngineService;
    $small = $engine->curveResistanceKn(100.0, 300.0);
    $large = $engine->curveResistanceKn(100.0, 1000.0);
    expect($small)->toBeGreaterThan($large);
});

it('curve resistance formula is mass * g * 6.3 / radius', function () {
    $engine = new InfPhysicsEngineService;
    $expected = 68.0 * 9.81 * 6.3 / 500.0;
    expect($engine->curveResistanceKn(68.0, 500.0))->toBeCloseTo($expected, 4);
});

it('gradient resistance is positive uphill and negative downhill', function () {
    $engine = new InfPhysicsEngineService;
    expect($engine->gradientResistanceKn(68.0, 10.0))->toBeGreaterThan(0);
    expect($engine->gradientResistanceKn(68.0, -10.0))->toBeLessThan(0);
});

it('gradient resistance is zero on flat track', function () {
    $engine = new InfPhysicsEngineService;
    expect($engine->gradientResistanceKn(68.0, 0.0))->toBe(0.0);
});

// ─── Braking distance ───────────────────────────────────────────────────────

it('braking distance from 10 m/s to standstill at 1 m/s² is 50 m', function () {
    $engine = new InfPhysicsEngineService;
    $dist = $engine->brakingDistanceM(10.0, 0.0, 1.0);
    // s = v²/(2a) = 100/2 = 50
    expect($dist)->toBeCloseTo(50.0, 1);
});

it('braking distance returns 0 when already at target speed', function () {
    $engine = new InfPhysicsEngineService;
    expect($engine->brakingDistanceM(10.0, 10.0, 1.0))->toBe(0.0);
    expect($engine->brakingDistanceM(5.0, 10.0, 1.0))->toBe(0.0);
});

it('braking distance returns 0 for zero deceleration', function () {
    $engine = new InfPhysicsEngineService;
    expect($engine->brakingDistanceM(10.0, 0.0, 0.0))->toBe(0.0);
});

// ─── Full simulation ─────────────────────────────────────────────────────────

it('simulate returns non-empty trace for a 5km flat track', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 100]];

    $trace = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 5.0, 'ascending');

    expect($trace)->not->toBeEmpty();
});

it('simulate trace includes required keys', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 80]];

    $trace = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 2.0, 'ascending');
    $first = $trace[0];

    expect($first)->toHaveKeys(['distance_m', 'km', 'v_kmh', 'a_mss', 'time_s', 'phase']);
});

it('simulate speed never exceeds MRSP at any point', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle(['max_speed_kmh' => 120]);
    $mrspSpeedKmh = 80;
    $mrsp = [['km' => 0.0, 'speed_kmh' => $mrspSpeedKmh]];

    $trace = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 10.0, 'ascending');

    foreach ($trace as $point) {
        expect($point['v_kmh'])->toBeLessThanOrEqualTo($mrspSpeedKmh + 0.5);
    }
});

it('simulate total time increases with distance (flat track)', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 100]];

    $trace5  = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 5.0, 'ascending');
    $trace10 = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 10.0, 'ascending');

    $time5  = (float) end($trace5)['time_s'];
    $time10 = (float) end($trace10)['time_s'];

    expect($time10)->toBeGreaterThan($time5);
});

it('simulate reaches target km within 20m tolerance', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 80]];

    $trace = $engine->simulate($vehicle, $mrsp, [], [], 5.0, 10.0, 'ascending');
    $lastKm = (float) end($trace)['km'];

    expect(abs($lastKm - 10.0))->toBeLessThan(0.020);
});

it('simulate higher rotating mass factor results in slower acceleration', function () {
    $engine = new InfPhysicsEngineService;

    $mrsp = [['km' => 0.0, 'speed_kmh' => 100]];

    $vLight = makeVehicle(['rotating_mass_factor_percent' => 5.0]);
    $vHeavy = makeVehicle(['rotating_mass_factor_percent' => 20.0]);

    $traceLight = $engine->simulate($vLight, $mrsp, [], [], 0.0, 5.0, 'ascending');
    $traceHeavy = $engine->simulate($vHeavy, $mrsp, [], [], 0.0, 5.0, 'ascending');

    $timeLight = (float) end($traceLight)['time_s'];
    $timeHeavy = (float) end($traceHeavy)['time_s'];

    // Heavier rotating mass → more time for same distance
    expect($timeHeavy)->toBeGreaterThan($timeLight);
});

it('simulate phases are always one of: accelerate, cruise, brake', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 80]];

    $trace = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 5.0, 'ascending');

    $validPhases = ['accelerate', 'cruise', 'brake'];
    foreach ($trace as $point) {
        expect($validPhases)->toContain($point['phase']);
    }
});

it('simulate uphill increases travel time vs flat track', function () {
    $engine = new InfPhysicsEngineService;
    $vehicle = makeVehicle();
    $mrsp = [['km' => 0.0, 'speed_kmh' => 100]];

    $flat = $engine->simulate($vehicle, $mrsp, [], [], 0.0, 5.0, 'ascending');
    $hill = $engine->simulate(
        $vehicle,
        $mrsp,
        [['km_start' => 0.0, 'km_end' => 5.0, 'gradient_permille' => 15.0]],
        [],
        0.0, 5.0, 'ascending'
    );

    $timeFlat = (float) end($flat)['time_s'];
    $timeHill = (float) end($hill)['time_s'];

    expect($timeHill)->toBeGreaterThan($timeFlat);
});
