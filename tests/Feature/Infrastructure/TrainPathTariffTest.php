<?php

use App\Models\InfDistancePriceBand;
use App\Models\InfTariff;
use App\Models\InfTimetablePrice;
use App\Services\Pricing\TariffService;
use Illuminate\Support\Facades\DB;
use Tests\Support\TimetableFixtures as Fx;

it('prices a train path like the legacy per-km price after migrating the price table', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    InfTimetablePrice::create(['line_id' => $line->id, 'train_type' => null, 'price_per_km' => 2.5, 'valid_from' => '2026-01-01']);
    InfTimetablePrice::create(['line_id' => $line->id, 'train_type' => 'freight', 'price_per_km' => 4, 'valid_from' => '2026-01-01']);

    // Re-run the data migration on the rows created in this test.
    $migration = require database_path('migrations/2026_11_16_140000_migrate_timetable_prices_to_tariffs.php');
    $migration->up();
    $migration->up(); // idempotent

    expect(DB::table('inf_tariffs')->where('subject', 'train_path')->count())->toBe(2);

    $a = Fx::element($line, 'operational_point', 0, 'A');
    $b = Fx::element($line, 'operational_point', 12, 'B');
    $path = Fx::trainPath($line, ['train_type' => 'freight'], ['2026-12-01']);
    Fx::stop($path, $a, 1, ['km_position' => 0]);
    Fx::stop($path, $b, 2, ['km_position' => 12]);
    $path->recalculateTotalKm();

    $legacy = InfTimetablePrice::findForLine($line->id, 'freight');
    $result = app(TariffService::class)->priceTrainPath($path->fresh());

    expect($result['net'])->toBe(round(12 * (float) $legacy->price_per_km, 2))->toBe(48.0)
        ->and($result['tax'])->toBe(0.0);
});

it('returns null when no train path tariff exists', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    $path = Fx::trainPath($line, [], ['2026-12-01']);

    expect(app(TariffService::class)->priceTrainPath($path))->toBeNull();
});

it('prices a train path in distance bands via the tariff component', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    $near = InfDistancePriceBand::create(['line_id' => $line->id, 'from_km' => 0, 'to_km' => 15, 'price_per_km' => 3.6, 'valid_from' => '2026-01-01']);
    InfDistancePriceBand::create(['line_id' => $line->id, 'from_km' => 15, 'to_km' => null, 'price_per_km' => 3.1, 'valid_from' => '2026-01-01']);
    $tariff = InfTariff::create(['subject' => 'train_path', 'name' => 'Trasse', 'line_id' => $line->id, 'valid_from' => '2026-01-01', 'tax_rate' => 0]);
    $tariff->components()->create(['name' => 'km', 'basis' => 'per_km', 'unit_price' => 0, 'distance_price_band_id' => $near->id]);

    $a = Fx::element($line, 'operational_point', 0, 'A');
    $b = Fx::element($line, 'operational_point', 20, 'B');
    $path = Fx::trainPath($line, [], ['2026-12-01']);
    Fx::stop($path, $a, 1, ['km_position' => 0]);
    Fx::stop($path, $b, 2, ['km_position' => 20]);
    $path->recalculateTotalKm();

    // 15 km x 3.60 + 5 km x 3.10
    expect(app(TariffService::class)->priceTrainPath($path->fresh())['net'])->toBe(69.5);
});

it('charges a train path for every operating day, with the engine and with the legacy km price', function () {
    Fx::enableTimetable();
    $line = Fx::line();
    InfTimetablePrice::create(['line_id' => $line->id, 'train_type' => null, 'price_per_km' => 2, 'valid_from' => '2026-01-01']);
    (require database_path('migrations/2026_11_16_140000_migrate_timetable_prices_to_tariffs.php'))->up();

    $a = Fx::element($line, 'operational_point', 0, 'A');
    $b = Fx::element($line, 'operational_point', 10, 'B');
    $path = Fx::trainPath($line, [], ['2026-12-01', '2026-12-02', '2026-12-03']);
    Fx::stop($path, $a, 1, ['km_position' => 0]);
    Fx::stop($path, $b, 2, ['km_position' => 10]);
    $path->update(['price_per_km' => 2]);
    $path->recalculateTotalKm();

    expect((float) $path->fresh()->total_price)->toBe(60.0) // 10 km x 2 EUR x 3 days
        ->and(app(TariffService::class)->priceTrainPath($path->fresh())['net'])->toBe(60.0);
});
