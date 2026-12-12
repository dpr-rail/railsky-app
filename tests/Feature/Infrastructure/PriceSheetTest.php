<?php

use App\Models\InfChangeFeeRule;
use App\Models\InfDiscount;
use App\Models\InfDistancePriceBand;
use App\Models\InfDistanceTable;
use App\Models\InfTariff;
use App\Services\PriceSheet\PriceSheetBuilder;
use App\Services\PriceSheet\PriceSheetDiffService;
use App\Services\PriceSheet\PriceSheetService;
use Tests\Support\TimetableFixtures as Fx;

function seedPriceSheetData(): InfTariff
{
    $tariff = InfTariff::create(['subject' => 'service', 'name' => 'Abstellung', 'service_kind' => 'stabling', 'valid_from' => '2026-01-01', 'tax_rate' => 19]);
    $tariff->components()->create(['name' => 'Tagesentgelt', 'basis' => 'per_time_unit', 'time_unit' => 'day', 'time_rounding' => 'ceil', 'unit_price' => 20, 'free_units' => 1]);
    $tariff->components()->create(['name' => 'Strom', 'basis' => 'per_quantity', 'unit_price' => 0, 'tiers' => [['from' => 0, 'to' => 10, 'unit_price' => 5], ['from' => 10, 'to' => null, 'unit_price' => 4]]]);
    InfDiscount::create(['name' => 'Rahmenvertrag', 'kind' => 'discount', 'type' => 'percent', 'value' => 10, 'scope' => 'all']);
    InfChangeFeeRule::create(['subject' => 'service', 'name' => 'Storno <7 Tage', 'action' => 'cancel', 'lead_time_from_hours' => 0, 'lead_time_to_hours' => 168, 'fee_type' => 'percent_of_order', 'value' => 50]);
    InfDistancePriceBand::create(['name' => 'Nahbereich', 'from_km' => 0, 'to_km' => 50, 'price_per_km' => 2.5, 'valid_from' => '2026-01-01']);

    return $tariff;
}

it('builds structured, keyed content for all sections', function () {
    seedPriceSheetData();
    $content = app(PriceSheetBuilder::class)->build('2026-12-01');

    expect(collect($content['sections'])->pluck('id')->all())
        ->toBe(['distance_prices', 'tariffs_service', 'discounts', 'change_fees']);
});

it('renders German html with formatted prices and conditions', function () {
    seedPriceSheetData();
    $version = app(PriceSheetService::class)->publish('NBN Preise 2027', '2027-01-01');
    $html = app(PriceSheetService::class)->render($version, 'html', 'de');

    expect($html)->toContain('<h1>NBN Preise 2027</h1>')
        ->and($html)->toContain('20,00 €')
        ->and($html)->toContain('Rahmenvertrag')
        ->and($html)->toContain('0–10: 5,00 €')
        ->and($html)->toContain('50 %');

    $en = app(PriceSheetService::class)->render($version, 'markdown', 'en');
    expect($en)->toContain('# NBN Preise 2027')->and($en)->toContain('€20.00');
});

it('shows new, removed and changed positions against the previous version', function () {
    $tariff = seedPriceSheetData();
    $service = app(PriceSheetService::class);
    $v1 = $service->publish('Preisblatt 2026', '2026-12-01');

    $tariff->components()->where('name', 'Tagesentgelt')->update(['unit_price' => 24]);
    InfDiscount::where('name', 'Rahmenvertrag')->delete();
    InfDiscount::create(['name' => 'Mengenrabatt', 'kind' => 'discount', 'type' => 'percent', 'value' => 5, 'scope' => 'all']);
    $v2 = $service->publish('Preisblatt 2027', '2027-01-01');

    $diff = app(PriceSheetDiffService::class)->diff($v1->content_json, $v2->content_json);

    expect($diff['tariffs_service']['changed'])->toHaveCount(1)
        ->and(array_values($diff['tariffs_service']['changed'])[0]['price'])->toEqual(['old' => 20.0, 'new' => 24.0])
        ->and($diff['discounts']['added'])->toHaveCount(1)
        ->and($diff['discounts']['removed'])->toHaveCount(1);

    $html = $service->render($v2, 'html', 'de', $v1);
    expect($html)->toContain('<del')->and($html)->toContain('<ins')
        ->and($html)->toContain('20,00 €')->and($html)->toContain('24,00 €')
        ->and($html)->toContain('Änderungen gegenüber Version #'.$v1->id);

    $md = $service->render($v2, 'markdown', 'de', $v1);
    expect($md)->toContain('~~20,00 €~~ **24,00 €**');
});

it('reports no changes for identical versions', function () {
    seedPriceSheetData();
    $service = app(PriceSheetService::class);
    $a = $service->publish('A', '2026-12-01');
    $b = $service->publish('B', '2026-12-01');

    expect(app(PriceSheetDiffService::class)->diff($a->content_json, $b->content_json))->toBe([])
        ->and($service->render($b, 'html', 'de', $a))->toContain('Keine Änderungen.');
});

it('does not allow published versions to be edited', function () {
    seedPriceSheetData();
    $version = app(PriceSheetService::class)->publish('A', '2026-12-01');

    expect(fn () => $version->update(['title' => 'changed']))->toThrow(LogicException::class);

    $fresh = $version->fresh();
    $fresh->update(['reservail_sheet_id' => 5]); // bookkeeping stays possible
    expect($fresh->fresh()->reservail_sheet_id)->toBe(5);
});

it('generates the distance table from the km positions of the operational points', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    Fx::element($line, 'operational_point', 0.0, 'A', 'A-Stadt');
    Fx::element($line, 'operational_point', 12.5, 'B', 'B-Dorf');
    Fx::element($line, 'operational_point', 30.0, 'C', 'C-Hafen');
    $table = InfDistanceTable::create(['name' => 'Netz', 'line_id' => $line->id, 'valid_from' => '2026-01-01']);

    expect(app(PriceSheetService::class)->generateDistances($table))->toBe(3)
        ->and($table->rows()->count())->toBe(3)
        ->and((float) $table->rows()->orderByDesc('distance_km')->first()->distance_km)->toBe(30.0);

    // idempotent
    app(PriceSheetService::class)->generateDistances($table);
    expect($table->rows()->count())->toBe(3);
});
