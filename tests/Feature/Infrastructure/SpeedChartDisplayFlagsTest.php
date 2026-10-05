<?php

use App\Models\InfElementType;
use App\Models\InfSpeedChartVersion;
use App\Services\SpeedChartPdfService;
use Illuminate\Support\Facades\View;
use Tests\Support\TimetableFixtures as Fx;

/**
 * The VzG entries (live from the line, and the stored version snapshot) carry each element type's
 * display switches, so the PDF can leave out the name of types that never have a meaningful one.
 */
function vzgLine(): array
{
    $line = Fx::line();
    InfElementType::where('code', 'operational_point')->update(['show_in_vzg' => true, 'show_code' => true, 'show_name' => true]);

    $named = Fx::element($line, 'operational_point', 1.0, 'BF1', 'Bf Sichtbar');
    $hiddenType = InfElementType::where('code', 'bridge')->firstOrFail();       // seeded: show_in_vzg = false
    $bridge = Fx::element($line, $hiddenType, 2.0, 'BR1', 'Brücke Unsichtbar');

    return [$line, $named, $bridge];
}

it('only takes element types that are shown in the VzG, and carries their display switches', function () {
    [$line, $named] = vzgLine();
    $nameless = Fx::elementType('custom_nameless', ['show_in_vzg' => true, 'show_code' => false, 'show_name' => false]);
    $other = Fx::element($line, $nameless, 3.0, 'NL1', 'Wird nicht gedruckt');

    $entries = collect(app(SpeedChartPdfService::class)->generateEntriesForLine($line))->keyBy('element_code');

    expect($entries->keys()->all())->toBe(['BF1', 'NL1'])                  // the bridge type is hidden
        ->and($entries['BF1'])->toMatchArray(['show_code' => true, 'show_name' => true, 'show_in_vzg' => true])
        ->and($entries['NL1'])->toMatchArray(['show_code' => false, 'show_name' => false, 'show_in_vzg' => true]);
});

it('stores the switches in the generated version snapshot too', function () {
    [$line] = vzgLine();
    $nameless = Fx::elementType('custom_nameless', ['show_in_vzg' => true, 'show_code' => false, 'show_name' => false]);
    Fx::element($line, $nameless, 3.0, 'NL1', 'Wird nicht gedruckt');
    $user = Fx::admin();

    $version = InfSpeedChartVersion::create([
        'line_id' => $line->id, 'direction' => InfSpeedChartVersion::DIRECTION_ASCENDING, 'version_code' => 'V1',
        'valid_from' => today(), 'status' => InfSpeedChartVersion::STATUS_DRAFT,
    ]);
    $version->generate($user);

    $entries = collect($version->fresh()->generated_data['entries'])->keyBy('element_code');

    expect($entries->keys()->all())->toBe(['BF1', 'NL1'])
        ->and($entries['BF1'])->toMatchArray(['show_code' => true, 'show_name' => true, 'show_in_vzg' => true])
        ->and($entries['NL1'])->toMatchArray(['show_code' => false, 'show_name' => false]);
});

it('leaves the name of a type with show_name off out of the printed VzG', function () {
    [$line] = vzgLine();
    $nameless = Fx::elementType('custom_nameless', ['show_in_vzg' => true, 'show_code' => false, 'show_name' => false]);
    Fx::element($line, $nameless, 3.0, 'NL1', 'Geheimname');
    Fx::element($line, 'operational_point', 6.0, 'BF2', 'Bf Ende');

    $captured = [];
    View::composer('pdf.speed-chart', function ($view) use (&$captured) {
        $captured = $view->getData();
    });
    $pdf = app(SpeedChartPdfService::class)->generateForLine($line)->output();
    expect(str_starts_with($pdf, '%PDF'))->toBeTrue();

    $html = view('pdf.speed-chart', $captured)->render();

    expect($html)->toContain('Bf Sichtbar')->toContain('Bf Ende')
        ->and($html)->not->toContain('Geheimname');
});

it('carries the switch of a custom type all the way from the line into the VzG row', function () {
    [$line] = vzgLine();
    $type = Fx::elementType('custom_lc_nameless', ['show_in_vzg' => true, 'show_name' => false]);
    $bu = Fx::element($line, $type, 4.0, 'BU1', 'BÜ Geheim');

    $rows = app(SpeedChartPdfService::class)->processEntriesForVzg(
        app(SpeedChartPdfService::class)->generateEntriesForLine($line), 'ascending'
    );
    expect(collect($rows)->firstWhere('element_code', 'BU1')['show_name'])->toBeFalse();
});
