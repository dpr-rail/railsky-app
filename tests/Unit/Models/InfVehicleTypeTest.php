<?php

use App\Models\InfVehicleType;

function vehicleWithCurve(array $curve, array $overrides = []): InfVehicleType
{
    $v = new InfVehicleType;
    $v->mass_t = $overrides['mass_t'] ?? 68.0;
    $v->rotating_mass_factor_percent = $overrides['rotating_mass_factor_percent'] ?? 8.0;
    $v->max_speed_kmh = $overrides['max_speed_kmh'] ?? 120;
    $v->power_kw = $overrides['power_kw'] ?? null;
    $v->davis_a = $overrides['davis_a'] ?? 1.0;
    $v->davis_b = $overrides['davis_b'] ?? 0.01;
    $v->davis_c = $overrides['davis_c'] ?? 0.0002;
    $v->traction_curve_data = $curve;

    return $v;
}

// ─── Traction curve interpolation ────────────────────────────────────────────

it('getTractionForceKn interpolates linearly between two points', function () {
    $v = vehicleWithCurve([
        ['v_kmh' => 0,   'f_kn' => 100.0],
        ['v_kmh' => 100, 'f_kn' => 50.0],
    ]);

    // At 50 km/h, exactly halfway → should be 75 kN
    $result = round($v->getTractionForceKn(50.0), 1);
    expect($result)->toBe(75.0);
});

it('getTractionForceKn returns max force when speed below first curve point', function () {
    $v = vehicleWithCurve([
        ['v_kmh' => 10, 'f_kn' => 90.0],
        ['v_kmh' => 80, 'f_kn' => 40.0],
    ]);

    expect(round($v->getTractionForceKn(0.0), 1))->toBe(90.0);
    expect(round($v->getTractionForceKn(5.0), 1))->toBe(90.0);
});

it('getTractionForceKn holds last value above curve end', function () {
    $v = vehicleWithCurve([
        ['v_kmh' => 0,   'f_kn' => 100.0],
        ['v_kmh' => 100, 'f_kn' => 20.0],
    ]);

    expect(round($v->getTractionForceKn(120.0), 1))->toBe(20.0);
    expect(round($v->getTractionForceKn(200.0), 1))->toBe(20.0);
});

it('getTractionForceKn is clamped to power limit at high speed', function () {
    $v = vehicleWithCurve(
        [
            ['v_kmh' => 0,   'f_kn' => 300.0],
            ['v_kmh' => 200, 'f_kn' => 200.0],
        ],
        ['power_kw' => 500]
    );

    // At 100 km/h: power limit = 500 * 3.6 / 100 = 18 kN → way below interpolated ~250 kN
    $force = $v->getTractionForceKn(100.0);
    $powerLimitKn = 500 * 3.6 / 100.0;

    expect($force)->toBeLessThan($powerLimitKn + 0.001);
});

it('getTractionForceKn is never negative', function () {
    $v = vehicleWithCurve([
        ['v_kmh' => 0,   'f_kn' => 50.0],
        ['v_kmh' => 100, 'f_kn' => 10.0],
    ]);

    expect($v->getTractionForceKn(50.0))->toBeGreaterThan(-0.001);
    expect($v->getTractionForceKn(0.0))->toBeGreaterThan(-0.001);
});

// ─── Davis resistance ────────────────────────────────────────────────────────

it('getDavisResistanceKn returns constant A for zero speed', function () {
    $v = vehicleWithCurve([], ['davis_a' => 1.5, 'davis_b' => 0.01, 'davis_c' => 0.0002]);
    expect(round($v->getDavisResistanceKn(0.0), 2))->toBe(1.5);
});

it('getDavisResistanceKn increases with speed', function () {
    $v = vehicleWithCurve([], ['davis_a' => 1.0, 'davis_b' => 0.01, 'davis_c' => 0.0002]);
    $w30 = $v->getDavisResistanceKn(30.0);
    $w80 = $v->getDavisResistanceKn(80.0);
    expect($w80)->toBeGreaterThan($w30);
});

it('getDavisResistanceKn is zero when all coefficients are zero', function () {
    $v = vehicleWithCurve([], ['davis_a' => 0, 'davis_b' => 0, 'davis_c' => 0]);
    expect($v->getDavisResistanceKn(100.0))->toBe(0.0);
});

// ─── Effective mass ───────────────────────────────────────────────────────────

it('getEffectiveMassKg scales with rotating mass factor', function () {
    $v5 = vehicleWithCurve([], ['mass_t' => 100.0, 'rotating_mass_factor_percent' => 5.0]);
    $v10 = vehicleWithCurve([], ['mass_t' => 100.0, 'rotating_mass_factor_percent' => 10.0]);

    expect($v10->getEffectiveMassKg())->toBeGreaterThan($v5->getEffectiveMassKg());
});

it('getEffectiveMassKg formula: mass_t * (1 + factor/100) * 1000', function () {
    $v = vehicleWithCurve([], ['mass_t' => 68.0, 'rotating_mass_factor_percent' => 8.0]);
    $expected = 68.0 * (1 + 8.0 / 100) * 1000;

    // Use round to avoid float precision issues
    expect(round($v->getEffectiveMassKg()))->toBe(round($expected));
});
