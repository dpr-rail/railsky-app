<?php

use App\Services\InfBuchfahrplanPdfService;
use Illuminate\Support\Facades\View;
use Tests\Support\TimetableFixtures as Fx;

/**
 * Every page of a Buchfahrplan PDF carries a running footer with the train number and the operating
 * days (dompdf repeats a fixed element on each page), in the single-train and in the combined layout.
 */
function footerFixturePath(): array
{
    $line = Fx::line();
    $type = Fx::elementType('operational_point');
    $type->update(['show_in_vzg' => true]);
    $a = Fx::element($line, $type, 1.0, 'FA', 'Bf Eins');
    $b = Fx::element($line, $type, 4.0, 'FB', 'Bf Zwei');

    $path = Fx::trainPath($line, ['train_number' => '70456'], ['2026-11-02', '2026-11-03']);
    Fx::stop($path, $a, 1, ['departure_time' => '09:00']);
    Fx::stop($path, $b, 2, ['arrival_time' => '09:12']);

    return [$path, '2026-11-02'];
}

/** @return array<string, mixed> data the service hands to the given PDF view */
function pdfViewData(string $view, Closure $generate): array
{
    $captured = [];
    View::composer($view, function ($v) use (&$captured) {
        $captured = $v->getData();
    });
    $generate();

    return $captured;
}

it('renders the footer in the single-train Buchfahrplan', function () {
    [$path] = footerFixturePath();

    $data = pdfViewData('pdf.buchfahrplan', fn () => app(InfBuchfahrplanPdfService::class)->generateRaw($path));
    $html = view('pdf.buchfahrplan', $data)->render();

    expect($html)->toContain('page-footer')
        ->toContain('Zug 70456')
        ->toContain('Verkehrstage:');
});

it('renders the footer in the combined Buchfahrplan', function () {
    [$path, $date] = footerFixturePath();

    $data = pdfViewData('pdf.buchfahrplan-combined', fn () => app(InfBuchfahrplanPdfService::class)->generateCombinedRaw([$path->id], $date));
    $html = view('pdf.buchfahrplan-combined', $data)->render();

    expect($html)->toContain('class="page-footer"')
        ->toContain('Bf Eins');
});

it('falls back to a dash when a train has no operating days', function () {
    $line = Fx::line();
    $type = Fx::elementType('operational_point');
    $type->update(['show_in_vzg' => true]);
    $path = Fx::trainPath($line, ['train_number' => '80001']);
    Fx::stop($path, Fx::element($line, $type, 1.0, 'NA', 'Bf Null'), 1, ['departure_time' => '10:00']);

    $data = pdfViewData('pdf.buchfahrplan', fn () => app(InfBuchfahrplanPdfService::class)->generateRaw($path));

    expect(view('pdf.buchfahrplan', $data)->render())->toContain('Verkehrstage: –');
});
