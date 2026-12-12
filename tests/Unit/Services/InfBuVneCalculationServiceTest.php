<?php

use App\Models\InfLevelCrossing;
use App\Models\InfLevelCrossingTrafficCount;
use App\Services\InfBuVneCalculationService;
use Illuminate\Support\Facades\DB;

// ─── Static lookup methods ─────────────────────────────────────────────────

it('lookupTa returns correct value for vst 50 and dp 6', function () {
    // TA_TABLE[50]: base=9.0, coeff=0.09 → 9.0 + 0.09 * 6 = 9.54
    $ta = InfBuVneCalculationService::lookupTa(50, 6.0);
    expect($ta)->toBe(9.54);
});

it('lookupTa uses next lower speed threshold for fractional vst', function () {
    // vst=35 → selects threshold 30: base=9.0, coeff=0.12
    // dp=10 → dpCat=10 → 9.0 + 0.12 * 10 = 10.2
    $ta = InfBuVneCalculationService::lookupTa(35.0, 10.0);
    expect($ta)->toBe(10.2);
});

it('categorizeDp rounds up to next BuVNe dp category', function () {
    expect(InfBuVneCalculationService::categorizeDp(5.0))->toBe(6.0);
    expect(InfBuVneCalculationService::categorizeDp(6.0))->toBe(6.0);
    expect(InfBuVneCalculationService::categorizeDp(7.5))->toBe(8.0);
    expect(InfBuVneCalculationService::categorizeDp(20.0))->toBe(20.0);
    expect(InfBuVneCalculationService::categorizeDp(25.0))->toBe(20.0); // capped at 20
});

it('lookupLa returns correct stopping distance for speed 50', function () {
    // LA_TABLE[50] = 41.0
    $la = InfBuVneCalculationService::lookupLa(50.0);
    expect($la)->toBe(41.0);
});

it('calcLa adds grade surcharge for downhill over 7 percent', function () {
    // LA_TABLE[30] = 22.0, downhill surcharge +5m = 27.0
    $la = InfBuVneCalculationService::calcLa(30.0, isDownhillOver7: true);
    expect($la)->toBe(27.0);
});

// ─── Path-specific formulas (verified mathematically) ─────────────────────

it('fussweg formula: sa equals (veue/fuss_speed) * (d + 1m sehpunkt)', function () {
    // sa_soll = (vZ / v_fuss) * (d + ds)
    // With veue=30, d=5, v_fuss=5, ds=1: sa = (30/5) * (5+1) = 36.0
    $veue = 30;
    $d = 5.0;
    $ds = InfBuVneCalculationService::SEHPUNKT_FUSS_M;    // 1.0
    $vFuss = InfBuVneCalculationService::FUSSWEG_SPEED_KMH; // 5.0

    $sa = round(($veue / $vFuss) * ($d + $ds), 1);
    expect($sa)->toBe(36.0);
});

it('strasse formula: sa equals (veue/3.6) * ta where ta comes from lookup table', function () {
    // ta(vst=50, dp=6) = 9.0 + 0.09 * 6 = 9.54
    // sa = (60/3.6) * 9.54 ≈ 159.0
    $ta = InfBuVneCalculationService::lookupTa(50.0, 6.0);  // 9.54
    $sa = round((60 / 3.6) * $ta, 1);
    expect($sa)->toBeGreaterThan(150.0)->and($sa)->toBeLessThan(170.0);
});

it('grade surcharge factor 1.2 increases sa soll by 20 percent', function () {
    $ta = InfBuVneCalculationService::lookupTa(50.0, 6.0);  // 9.54
    $saFlat = round((60 / 3.6) * $ta * 1.0, 1);
    $saSteep = round((60 / 3.6) * $ta * InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR, 1);

    expect($saSteep)->toBeGreaterThan($saFlat)
        ->and(round($saSteep / $saFlat, 1))->toBe(1.2);
});

it('privatweg uses fixed 10 kmh yielding longer ta than strasse at 50 kmh', function () {
    // privatweg: ta(vst=10, dp=6) = 13.0 + 0.36*6 = 15.16
    // straße:    ta(vst=50, dp=6) = 9.0  + 0.09*6 = 9.54
    $taPrivatweg = InfBuVneCalculationService::lookupTa(
        InfBuVneCalculationService::V_PRIVATWEG_KMH, // 10.0
        6.0
    );
    $taStrasse = InfBuVneCalculationService::lookupTa(50.0, 6.0);

    expect($taPrivatweg)->toBeGreaterThan($taStrasse);
    // sa privatweg: (60/3.6) * 15.16 ≈ 252.7 > sa strasse ≈ 159.0
    $saPrivatweg = round((60 / 3.6) * $taPrivatweg, 1);
    expect($saPrivatweg)->toBeGreaterThan(200.0);
});

// ─── K-value calculation ───────────────────────────────────────────────────

it('traffic count recalculate computes k_daily correctly from vehicle counts', function () {
    // Ki = (M×0.5 + PKW×1 + LKW×2 + Lkz×3.5) × 1.1
    // With M=0, PKW=100, LKW=20, Lkz=5: PCU = 0 + 100 + 40 + 17.5 = 157.5
    // K_daily = 157.5 × 1.1 = 173.25 → rounded to 173.3
    $count = new InfLevelCrossingTrafficCount;
    $count->total_motorcycles = 0;
    $count->total_cars = 100;
    $count->total_trucks = 20;
    $count->total_truck_trains = 5;

    $count->recalculate();

    expect($count->pcu_sum)->toBe('157.5')
        ->and($count->k_daily)->toBe('173.3');
});

it('level crossing average k value is calculated from traffic counts', function () {
    $lineId = DB::table('inf_lines')->insertGetId([
        'code' => 'K-TEST-'.rand(1000, 9999),
        'name' => 'K-Wert Teststrecke',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $crossing = InfLevelCrossing::create([
        'inf_line_id' => $lineId,
        'bu_number' => 'BU-K001',
        'km_position' => 5.0,
        'is_active' => true,
    ]);

    // Add 3 traffic counts with known k_daily values
    InfLevelCrossingTrafficCount::create([
        'inf_level_crossing_id' => $crossing->id,
        'count_day' => 1,
        'count_date' => now()->subDays(3),
        'k_daily' => 100.0,
    ]);
    InfLevelCrossingTrafficCount::create([
        'inf_level_crossing_id' => $crossing->id,
        'count_day' => 2,
        'count_date' => now()->subDays(2),
        'k_daily' => 200.0,
    ]);
    InfLevelCrossingTrafficCount::create([
        'inf_level_crossing_id' => $crossing->id,
        'count_day' => 3,
        'count_date' => now()->subDays(1),
        'k_daily' => 300.0,
    ]);

    // K = (100 + 200 + 300) / 3 = 200.0
    $k = $crossing->calculateAverageKValue();
    expect($k)->toBe(200.0);
});
