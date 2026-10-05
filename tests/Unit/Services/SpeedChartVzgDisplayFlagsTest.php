<?php

use App\Services\SpeedChartPdfService;

/**
 * Per element type, an admin can switch off printing the code and/or the name in the VzG
 * (Elementtypen-Verwaltung). The flags travel from the entry into the row the views read.
 */
function vzgEntry(array $overrides = []): array
{
    return $overrides + [
        'km' => 1.0, 'km_to' => 1.0, 'element_id' => 1, 'element_code' => 'X1', 'element_name' => 'Bf Eins',
        'element_type' => 'Betriebsstelle', 'element_type_code' => 'operational_point', 'attributes' => [],
    ];
}

it('carries the display flags of an element type into the VzG row', function () {
    $rows = app(SpeedChartPdfService::class)->processEntriesForVzg([vzgEntry(['show_code' => false, 'show_name' => false])], 'ascending');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['show_code'])->toBeFalse()
        ->and($rows[0]['show_name'])->toBeFalse()
        ->and($rows[0]['element_name'])->toBe('Bf Eins'); // the data stays, only the printing is suppressed by the view
});

it('prints code and name by default', function () {
    $rows = app(SpeedChartPdfService::class)->processEntriesForVzg([vzgEntry()], 'ascending');

    expect($rows[0]['show_code'])->toBeTrue()->and($rows[0]['show_name'])->toBeTrue();
});

it('lets code and name be switched off independently', function (bool $code, bool $name) {
    $rows = app(SpeedChartPdfService::class)->processEntriesForVzg([vzgEntry(['show_code' => $code, 'show_name' => $name])], 'ascending');

    expect([$rows[0]['show_code'], $rows[0]['show_name']])->toBe([$code, $name]);
})->with([[true, false], [false, true]]);

it('keeps the flags in both directions', function (string $direction) {
    $rows = app(SpeedChartPdfService::class)->processEntriesForVzg([vzgEntry(['show_name' => false])], $direction);

    expect($rows[0]['show_name'])->toBeFalse();
})->with(['ascending', 'descending']);
