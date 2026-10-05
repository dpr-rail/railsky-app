<?php

use App\Services\SpeedChartPdfService;

/**
 * VzG: gradient zones drive the zigzag markers on the rows they cover, with a blank marker row where the
 * pattern changes; and Lf7 signs are solid ("nach Passieren") unless they carry the BÜ supplement.
 */
function gradient(float $km, float $lengthM, string $key = 'gradient_ascending_permille', float $permille = 12, array $overrides = []): array
{
    return $overrides + [
        'km' => $km, 'km_to' => $km, 'element_id' => (int) ($km * 1000), 'element_code' => "G{$km}", 'element_name' => '',
        'element_type' => 'Neigungsänderung', 'element_type_code' => 'gradient_change',
        'show_in_vzg' => false, // the type has no row of its own, but its zones still count
        'attributes' => ['length_m' => ['value' => $lengthM], $key => ['value' => $permille]],
    ];
}

function station(float $km, string $name = 'Bf'): array
{
    return [
        'km' => $km, 'km_to' => $km, 'element_id' => 9000 + (int) ($km * 100), 'element_code' => $name, 'element_name' => $name,
        'element_type' => 'Betriebsstelle', 'element_type_code' => 'operational_point', 'attributes' => [], 'show_in_vzg' => true,
    ];
}

function vzg(array $entries, string $direction = 'ascending'): array
{
    return app(SpeedChartPdfService::class)->processEntriesForVzg($entries, $direction);
}

/** @return list<array{0: float, 1: int, 2: string}> [km, zigzag_count, element_type] of every row */
function vzgShape(array $rows): array
{
    return array_map(fn ($r) => [(float) $r['km'], $r['zigzag_count'] ?? 0, $r['element_type']], $rows);
}

// ── gradient zones ───────────────────────────────────────────────────────────

it('marks rows inside a gradient zone with the zigzag count of its steepness', function (float $permille, int $count) {
    $rows = vzg([gradient(10.0, 1000, 'gradient_ascending_permille', $permille), station(10.5)]);
    $station = collect($rows)->firstWhere('element_type', 'operational_point');

    expect($station['zigzag_count'])->toBe($count);
})->with([
    'under 10‰: none' => [5.0, 0],
    '10‰: one' => [10.0, 1],
    '20‰: still one' => [20.0, 1],
    'over 20‰: two' => [25.0, 2],
]);

it('treats a descending gradient by its absolute steepness', function () {
    $rows = vzg([gradient(10.0, 1000, 'gradient_descending_permille', 12), station(10.5)]);

    expect(collect($rows)->firstWhere('element_type', 'operational_point')['zigzag_count'])->toBe(1);
});

it('adds a blank marker row where the zigzag pattern starts and where it ends', function () {
    $rows = vzg([gradient(10.0, 1000), station(10.5)]);

    expect(vzgShape($rows))->toBe([
        [10.0, 1, 'gradient_end'],        // pattern starts (the gradient_change element itself prints no row)
        [10.5, 1, 'operational_point'],
        [11.0, 0, 'gradient_end'],        // pattern ends after the 1000 m
    ]);
    expect($rows[0]['is_gradient_end'])->toBeTrue()->and($rows[0]['element_name'])->toBe('');
});

it('never prints a row for a gradient_change whose type is hidden in the VzG', function () {
    $rows = vzg([gradient(10.0, 1000), station(10.5)]);

    expect(collect($rows)->where('is_gradient_change', true))->toBeEmpty();
});

it('prints the gradient row itself when its type is visible, without a duplicate marker at that km', function () {
    $rows = vzg([gradient(10.0, 1000, 'gradient_ascending_permille', 12, ['show_in_vzg' => true])]);

    $atTen = collect($rows)->filter(fn ($r) => round($r['km'], 1) === 10.0);
    expect($atTen)->toHaveCount(1)
        ->and($atTen->first()['is_gradient_change'])->toBeTrue()
        ->and($atTen->first()['gradient_length_m'])->toBe(1000.0);
});

it('does not duplicate a marker where a row already exists', function () {
    $rows = vzg([gradient(10.0, 1000), station(10.0, 'Start')]);

    expect(collect($rows)->filter(fn ($r) => round($r['km'], 1) === 10.0))->toHaveCount(1);
});

it('adds no blank row between two zones of the same bucket that directly border each other', function () {
    // an incline modelled as consecutive segments: 10.0–11.0 and 11.0–12.0, both 12‰
    $rows = vzg([gradient(10.0, 1000), gradient(11.0, 1000), station(11.0, 'Mitte')]);

    expect(vzgShape($rows))->toBe([
        [10.0, 1, 'gradient_end'],
        [11.0, 1, 'operational_point'],   // the one row at the shared boundary is the station itself, still zigzag 1
        [12.0, 0, 'gradient_end'],
    ]);
});

it('bridges a few metres of survey imprecision between two segments of one incline', function () {
    // 2 m gap between the segments must not be misread as "no gradient" (spurious blank row)
    $rows = vzg([gradient(10.0, 1000), gradient(11.002, 998)]);

    expect(array_map(fn ($s) => $s[1], vzgShape($rows)))->toBe([1, 0]); // started once, ended once
});

it('keeps a real flat stretch between two inclines', function () {
    // 10.0–11.0 (12‰), flat 11.0–11.5, then 11.5–12.5 (25‰)
    $rows = vzg([gradient(10.0, 1000), gradient(11.5, 1000, 'gradient_ascending_permille', 25)]);

    expect(vzgShape($rows))->toBe([
        [10.0, 1, 'gradient_end'],
        [11.0, 0, 'gradient_end'],        // flat again
        [11.5, 2, 'gradient_end'],        // steeper incline
        [12.5, 0, 'gradient_end'],
    ]);
});

it('ignores gradient elements without a length or without a gradient value', function () {
    $noLength = gradient(10.0, 0);
    $noValue = gradient(12.0, 1000);
    $noValue['attributes'] = ['length_m' => ['value' => 1000]];

    $rows = vzg([$noLength, $noValue, station(10.5), station(12.5)]);

    expect(collect($rows)->every(fn ($r) => $r['zigzag_count'] === 0))->toBeTrue()
        ->and(collect($rows)->where('element_type', 'gradient_end'))->toBeEmpty();
});

it('computes the zones independent of the direction and sorts the rows by it', function () {
    $asc = vzg([gradient(10.0, 1000), station(10.5)], 'ascending');
    $desc = vzg([gradient(10.0, 1000), station(10.5)], 'descending');

    expect(array_column(vzgShape($asc), 0))->toBe([10.0, 10.5, 11.0])
        ->and(array_column(vzgShape($desc), 0))->toBe([11.0, 10.5, 10.0])
        ->and(collect($desc)->firstWhere('element_type', 'operational_point')['zigzag_count'])->toBe(1);
});

// ── Lf7 / Zs3: solid or dashed speed change ──────────────────────────────────

function isImmediate(string $type, array $attributes = [], string $name = ''): bool
{
    $method = new ReflectionMethod(SpeedChartPdfService::class, 'isImmediateSpeedChange');

    return $method->invoke(app(SpeedChartPdfService::class), $type, $attributes, $name);
}

it('draws a plain Lf7 solid, regardless of the name', function () {
    expect(isImmediate('lf7_sign'))->toBeFalse()
        ->and(isImmediate('lf7'))->toBeFalse()
        // "LF7_RI_BUE7" names a location (towards BÜ 7), it is not a Lf7 with BÜ supplement
        ->and(isImmediate('lf7_sign', [], 'LF7_RI_BUE7'))->toBeFalse()
        ->and(isImmediate('lf7_sign', [], 'Lf7 BU 12'))->toBeFalse();
});

it('draws a Lf7 with the BÜ supplement dashed (immediate)', function () {
    expect(isImmediate('lf7_bue_sign'))->toBeTrue()
        ->and(isImmediate('lf7_sign', ['is_level_crossing' => ['value' => true]]))->toBeTrue()
        ->and(isImmediate('lf7_sign', ['bu' => ['value' => true]]))->toBeTrue()
        ->and(isImmediate('lf7_sign', ['has_level_crossing' => ['value' => true]]))->toBeTrue();
});

it('recognises a Lf7 given by the signal type attribute', function () {
    expect(isImmediate('signal', ['signal_type' => ['value' => 'lf7']]))->toBeFalse()
        ->and(isImmediate('signal', ['signal_type' => ['value' => 'lf7'], 'is_level_crossing' => ['value' => true]]))->toBeTrue();
});

it('treats Zs3 as immediate', function () {
    expect(isImmediate('zs3'))->toBeTrue()
        ->and(isImmediate('signal', ['signal_type' => ['value' => 'Zs3']]))->toBeTrue()
        ->and(isImmediate('signal', [], 'Zs 3 Hp'))->toBeTrue();
});

it('lets an explicit end point validity win over the sign heuristics', function () {
    expect(isImmediate('lf7_sign', ['end_point_validity' => ['value' => 'immediate']]))->toBeTrue()
        ->and(isImmediate('zs3', ['end_point_validity' => ['value' => 'afterPassing']]))->toBeFalse();
});

it('defaults to "after passing" for other elements', function () {
    expect(isImmediate('speed_restriction'))->toBeFalse()
        ->and(isImmediate('speed_restriction', ['is_immediate' => ['value' => true]]))->toBeTrue();
});

it('reflects the Lf7 line style in the VzG row of a speed change', function () {
    $sign = fn (string $type) => [
        'km' => 5.0, 'km_to' => 5.0, 'element_id' => 1, 'element_code' => 'S', 'element_name' => '', 'element_type' => $type,
        'element_type_code' => $type, 'show_in_vzg' => true, 'attributes' => ['speed_kmh' => ['value' => 60]],
    ];

    $plain = vzg([$sign('lf7_sign')])[0];
    $bue = vzg([$sign('lf7_bue_sign')])[0];

    expect($plain['speed'])->toBe(60)->and($plain['speed_changed'])->toBeTrue()->and($plain['is_immediate'])->toBeFalse()
        ->and($bue['is_immediate'])->toBeTrue();
});
