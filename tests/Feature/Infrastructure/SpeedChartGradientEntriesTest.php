<?php

use App\Models\InfElementType;
use App\Models\InfSpeedChartVersion;
use App\Services\SpeedChartPdfService;
use Tests\Support\TimetableFixtures as Fx;

/**
 * gradient_change elements must reach the VzG zigzag computation although their own type is hidden
 * (show_in_vzg = false) — both when read live from the line and in the stored version snapshot.
 * Every other hidden type stays out.
 */
function gradientLine(): array
{
    $line = Fx::line();
    InfElementType::where('code', 'operational_point')->update(['show_in_vzg' => true]);

    Fx::element($line, 'operational_point', 10.5, 'BF', 'Bf Mitte');
    Fx::element($line, InfElementType::where('code', 'gradient_change')->firstOrFail(), 10.0, 'GR1', 'Neigung');
    Fx::element($line, InfElementType::where('code', 'bridge')->firstOrFail(), 10.2, 'BR', 'Brücke');
    Fx::element($line, InfElementType::where('code', 'switch')->firstOrFail(), 10.3, 'WE', 'Weiche');

    return [$line];
}

it('admits gradient changes (flagged as hidden) but no other hidden type', function () {
    [$line] = gradientLine();

    $entries = collect(app(SpeedChartPdfService::class)->generateEntriesForLine($line))->keyBy('element_code');

    expect($entries->keys()->all())->toBe(['GR1', 'BF'])                  // sorted by km; no bridge, no switch
        ->and($entries['GR1']['show_in_vzg'])->toBeFalse()                 // lets processEntriesForVzg() suppress the row itself
        ->and($entries['GR1']['element_type_code'])->toBe('gradient_change')
        ->and($entries['BF']['show_in_vzg'])->toBeTrue();
});

it('gives the version snapshot the same entries', function () {
    [$line] = gradientLine();
    $version = InfSpeedChartVersion::create([
        'line_id' => $line->id, 'direction' => InfSpeedChartVersion::DIRECTION_ASCENDING, 'version_code' => 'V1',
        'valid_from' => today(), 'status' => InfSpeedChartVersion::STATUS_DRAFT,
    ]);
    $version->generate(Fx::admin());

    $entries = collect($version->fresh()->generated_data['entries'])->keyBy('element_code');

    expect($entries->keys()->all())->toBe(['GR1', 'BF'])
        ->and($entries['GR1']['show_in_vzg'])->toBeFalse();
});

it('never prints a row of its own for the admitted gradient change', function () {
    [$line] = gradientLine();
    $service = app(SpeedChartPdfService::class);

    $rows = $service->processEntriesForVzg($service->generateEntriesForLine($line), 'ascending');

    expect(collect($rows)->pluck('element_code')->filter()->all())->toBe(['BF'])
        ->and(collect($rows)->where('is_gradient_change', true))->toBeEmpty();
});
