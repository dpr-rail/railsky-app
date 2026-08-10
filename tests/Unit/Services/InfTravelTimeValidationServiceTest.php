<?php

use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfLine;
use App\Models\InfTrainPath;
use App\Models\InfTravelTime;
use App\Services\InfTravelTimeValidationService;

// ─── Fixtures ──────────────────────────────────────────────────────────────

function tvOperationalPointType(): InfElementType
{
    // Seeded by database/migrations/infrastructure/2026_01_25_100004_seed_default_element_types.php
    return InfElementType::firstOrCreate(
        ['code' => 'operational_point'],
        ['name_de' => 'Betriebsstelle', 'is_point_element' => true, 'is_system_type' => true, 'is_active' => true],
    );
}

function tvLine(array $overrides = []): InfLine
{
    return InfLine::create(array_merge([
        'code' => 'TL-'.uniqid(),
        'name' => 'Test Line',
    ], $overrides));
}

function tvElement(InfLine $line, InfElementType $type, float $kmFrom, string $code): InfElement
{
    return InfElement::create([
        'line_id' => $line->id,
        'element_type_id' => $type->id,
        'code' => $code,
        'name' => "Bahnhof {$code}",
        'km_from' => $kmFrom,
    ]);
}

/**
 * A two-stop train path (A → B) with the given actual times, plus a matching
 * InfTravelTime template between A and B (required minutes).
 *
 * @return array{0: InfTrainPath, 1: InfElement, 2: InfElement}
 */
function tvTrainPathWithStops(InfLine $line, InfElementType $type, int $requiredMinutes, string $departureA, string $arrivalB): InfTrainPath
{
    $a = tvElement($line, $type, 0.0, 'A-'.uniqid());
    $b = tvElement($line, $type, 5.0, 'B-'.uniqid());

    InfTravelTime::create([
        'line_id' => $line->id,
        'from_element_id' => $a->id,
        'to_element_id' => $b->id,
        'travel_time_minutes' => $requiredMinutes,
        'valid_from' => now()->subDay(),
    ]);

    $trainPath = InfTrainPath::create([
        'line_id' => $line->id,
        'train_number' => '12345',
        'train_type' => InfTrainPath::TYPE_PASSENGER,
    ]);

    $trainPath->stops()->create(['element_id' => $a->id, 'sort_order' => 1, 'departure_time' => $departureA]);
    $trainPath->stops()->create(['element_id' => $b->id, 'sort_order' => 2, 'arrival_time' => $arrivalB]);

    return $trainPath;
}

// ─── Tests ─────────────────────────────────────────────────────────────────

it('flags underrun when the actual elapsed time is shorter than the resolved travel time', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $trainPath = tvTrainPathWithStops($line, $type, 10, '10:00', '10:05'); // 5 min actual vs. 10 min required

    app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBe('underrun');
    expect($trainPath->travel_time_warning_notes)->not->toBeNull();
});

it('flags overrun when the actual elapsed time is longer than the resolved travel time', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $trainPath = tvTrainPathWithStops($line, $type, 10, '10:00', '10:25'); // 25 min actual vs. 10 min required

    app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBe('overrun');
    expect($trainPath->travel_time_warning_notes)->not->toBeNull();
});

it('clears the warning when the actual elapsed time matches the resolved travel time exactly', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $trainPath = tvTrainPathWithStops($line, $type, 10, '10:00', '10:10'); // exactly 10 min

    app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBeNull();
    expect($trainPath->travel_time_warning_notes)->toBeNull();
});

it('re-validating clears a previous warning once times no longer deviate', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $trainPath = tvTrainPathWithStops($line, $type, 10, '10:00', '10:05');

    $service = app(InfTravelTimeValidationService::class);
    $service->validateAndFlag($trainPath);
    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBe('underrun');

    $trainPath->stops()->where('sort_order', 2)->update(['arrival_time' => '10:10']);
    $service->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBeNull();
});

it('does not validate when fewer than two stops have known times', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $a = tvElement($line, $type, 0.0, 'A');

    $trainPath = InfTrainPath::create([
        'line_id' => $line->id,
        'train_number' => '999',
        'train_type' => InfTrainPath::TYPE_PASSENGER,
    ]);
    $trainPath->stops()->create(['element_id' => $a->id, 'sort_order' => 1, 'departure_time' => '10:00']);

    app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBeNull();
});

it('underrun takes precedence over overrun when a train path has multiple deviating segments', function () {
    $line = tvLine();
    $type = tvOperationalPointType();
    $a = tvElement($line, $type, 0.0, 'A');
    $b = tvElement($line, $type, 5.0, 'B');
    $c = tvElement($line, $type, 10.0, 'C');

    InfTravelTime::create([
        'line_id' => $line->id, 'from_element_id' => $a->id, 'to_element_id' => $b->id,
        'travel_time_minutes' => 10, 'valid_from' => now()->subDay(),
    ]);
    InfTravelTime::create([
        'line_id' => $line->id, 'from_element_id' => $b->id, 'to_element_id' => $c->id,
        'travel_time_minutes' => 10, 'valid_from' => now()->subDay(),
    ]);

    $trainPath = InfTrainPath::create([
        'line_id' => $line->id,
        'train_number' => '54321',
        'train_type' => InfTrainPath::TYPE_PASSENGER,
    ]);

    // A → B: overrun (20 min actual vs 10 required); B → C: underrun (5 min actual vs 10 required)
    $trainPath->stops()->create(['element_id' => $a->id, 'sort_order' => 1, 'departure_time' => '10:00']);
    $trainPath->stops()->create(['element_id' => $b->id, 'sort_order' => 2, 'arrival_time' => '10:20', 'departure_time' => '10:21']);
    $trainPath->stops()->create(['element_id' => $c->id, 'sort_order' => 3, 'arrival_time' => '10:26']);

    app(InfTravelTimeValidationService::class)->validateAndFlag($trainPath);

    $trainPath->refresh();
    expect($trainPath->travel_time_warning)->toBe('underrun');
    expect(substr_count($trainPath->travel_time_warning_notes, "\n"))->toBe(1); // two deviation lines
});
