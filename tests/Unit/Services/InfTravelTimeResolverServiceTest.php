<?php

use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfLine;
use App\Models\InfTravelTime;
use App\Models\InfVehicleType;
use App\Services\InfTravelTimeResolverService;

// ─── Fixtures ──────────────────────────────────────────────────────────────

function ttrOperationalPointType(): InfElementType
{
    // Seeded by database/migrations/infrastructure/2026_01_25_100004_seed_default_element_types.php
    return InfElementType::firstOrCreate(
        ['code' => 'operational_point'],
        ['name_de' => 'Betriebsstelle', 'is_point_element' => true, 'is_system_type' => true, 'is_active' => true],
    );
}

function ttrLine(array $overrides = []): InfLine
{
    return InfLine::create(array_merge([
        'code' => 'TL-'.uniqid(),
        'name' => 'Test Line',
    ], $overrides));
}

function ttrElement(InfLine $line, InfElementType $type, float $kmFrom, string $code): InfElement
{
    return InfElement::create([
        'line_id' => $line->id,
        'element_type_id' => $type->id,
        'code' => $code,
        'name' => "Bahnhof {$code}",
        'km_from' => $kmFrom,
    ]);
}

function ttrVehicle(array $overrides = []): InfVehicleType
{
    return InfVehicleType::create(array_merge([
        'code' => 'VT-'.uniqid(),
        'name' => 'Test Vehicle',
        'mass_t' => 68.0,
        'rotating_mass_factor_percent' => 8.0,
        'max_speed_kmh' => 120,
        'davis_a' => 1.0,
        'davis_b' => 0.01,
        'davis_c' => 0.0002,
        'service_brake_deceleration_mss' => 0.6,
        'traction_curve_data' => [
            ['v_kmh' => 0, 'f_kn' => 90.0],
            ['v_kmh' => 120, 'f_kn' => 20.0],
        ],
        'is_active' => true,
    ], $overrides));
}

// ─── fixed_template ──────────────────────────────────────────────────────────

it('fixed_template line resolves the matching InfTravelTime value', function () {
    $type = ttrOperationalPointType();
    $line = ttrLine();
    $from = ttrElement($line, $type, 0.0, 'A');
    $to = ttrElement($line, $type, 5.0, 'B');

    InfTravelTime::create([
        'line_id' => $line->id,
        'from_element_id' => $from->id,
        'to_element_id' => $to->id,
        'travel_time_minutes' => 12,
        'valid_from' => now()->subDay(),
    ]);

    $minutes = app(InfTravelTimeResolverService::class)
        ->resolveSegmentMinutes($line, $from, $to, 'ascending', null);

    expect($minutes)->toBe(12);
});

it('fixed_template line falls back to 5 minutes when no template exists', function () {
    $type = ttrOperationalPointType();
    $line = ttrLine();
    $from = ttrElement($line, $type, 0.0, 'A');
    $to = ttrElement($line, $type, 5.0, 'B');

    $minutes = app(InfTravelTimeResolverService::class)
        ->resolveSegmentMinutes($line, $from, $to, 'ascending', null);

    expect($minutes)->toBe(5);
});

it('fixed_template line finds the template regardless of from/to order', function () {
    $type = ttrOperationalPointType();
    $line = ttrLine();
    $from = ttrElement($line, $type, 0.0, 'A');
    $to = ttrElement($line, $type, 5.0, 'B');

    InfTravelTime::create([
        'line_id' => $line->id,
        'from_element_id' => $to->id,
        'to_element_id' => $from->id,
        'travel_time_minutes' => 9,
        'valid_from' => now()->subDay(),
    ]);

    $minutes = app(InfTravelTimeResolverService::class)
        ->resolveSegmentMinutes($line, $from, $to, 'ascending', null);

    expect($minutes)->toBe(9);
});

// ─── physics_calculation ─────────────────────────────────────────────────────

it('physics_calculation line with a vehicle returns a positive minute value from the simulation', function () {
    $type = ttrOperationalPointType();
    $line = ttrLine(['travel_time_calculation_method' => InfLine::CALC_METHOD_PHYSICS]);
    $from = ttrElement($line, $type, 0.0, 'A');
    $to = ttrElement($line, $type, 10.0, 'B');
    $vehicle = ttrVehicle();

    $minutes = app(InfTravelTimeResolverService::class)
        ->resolveSegmentMinutes($line, $from, $to, 'ascending', $vehicle);

    expect($minutes)->toBeGreaterThan(0);
});

it('physics_calculation line without a vehicle falls back to fixed_template behaviour', function () {
    $type = ttrOperationalPointType();
    $line = ttrLine(['travel_time_calculation_method' => InfLine::CALC_METHOD_PHYSICS]);
    $from = ttrElement($line, $type, 0.0, 'A');
    $to = ttrElement($line, $type, 5.0, 'B');

    InfTravelTime::create([
        'line_id' => $line->id,
        'from_element_id' => $from->id,
        'to_element_id' => $to->id,
        'travel_time_minutes' => 7,
        'valid_from' => now()->subDay(),
    ]);

    $resolver = app(InfTravelTimeResolverService::class);

    expect($resolver->resolveSegmentMinutes($line, $from, $to, 'ascending', null))->toBe(7);
});

// ─── usesFixedTemplateFallback ───────────────────────────────────────────────

it('usesFixedTemplateFallback is true only when physics_calculation is selected without a vehicle', function () {
    $physicsLine = ttrLine(['travel_time_calculation_method' => InfLine::CALC_METHOD_PHYSICS]);
    $fixedLine = ttrLine();
    $vehicle = ttrVehicle();
    $resolver = app(InfTravelTimeResolverService::class);

    expect($resolver->usesFixedTemplateFallback($physicsLine, null))->toBeTrue();
    expect($resolver->usesFixedTemplateFallback($physicsLine, $vehicle))->toBeFalse();
    expect($resolver->usesFixedTemplateFallback($fixedLine, null))->toBeFalse();
});
