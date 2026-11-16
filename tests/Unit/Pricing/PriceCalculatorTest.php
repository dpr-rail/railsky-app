<?php

use App\Services\Pricing\PriceCalculator;

$vectors = json_decode(file_get_contents(__DIR__.'/../../Fixtures/pricing_vectors.json'), true);

// The same vectors are executed by the PHP port in Reservail (includes/pricing.php).
it('calculates the shared price vectors', function (array $case) {
    $result = (new PriceCalculator)->calculate($case['input'], $case['tariffs'], $case['discounts']);

    expect($result['net'])->toBe((float) $case['expect']['net'])
        ->and($result['tax'])->toBe((float) $case['expect']['tax'])
        ->and($result['gross'])->toBe((float) $case['expect']['gross'])
        ->and($result['items'])->toHaveCount($case['expect']['items']);
})->with(array_map(fn ($c) => [$c], array_column($vectors['calculate'], null, 'name')));

it('calculates the shared change fee vectors', function (array $case) {
    $result = (new PriceCalculator)->calculateChangeFee($case['input'], $case['rules']);

    expect($result['fee'])->toBe((float) $case['expect']['fee'])
        ->and($result['rule_id'])->toBe($case['expect']['rule_id']);
})->with(array_map(fn ($c) => [$c], array_column($vectors['change_fee'], null, 'name')));

it('returns an empty price when no tariff applies', function () {
    $result = (new PriceCalculator)->calculate(['subject' => 'service', 'service_kind' => 'fuel'], [], []);

    expect($result['items'])->toBe([])->and($result['gross'])->toBe(0.0);
});

it('never discounts below zero', function () {
    $result = (new PriceCalculator)->calculate(
        ['subject' => 'service', 'service_kind' => 'water', 'quantity' => 1, 'at' => '2026-12-01'],
        [['id' => 1, 'subject' => 'service', 'name' => 'W', 'service_kind' => 'water', 'tax_rate' => 0, 'components' => [['id' => 1, 'name' => 'W', 'basis' => 'per_quantity', 'unit_price' => 3]]]],
        [['id' => 1, 'name' => 'Big', 'kind' => 'discount', 'type' => 'fixed', 'value' => 100, 'scope' => 'all', 'stackable' => true]],
    );

    expect($result['net'])->toBe(0.0);
});

it('ignores a non-stackable discount when a better one exists', function () {
    $tariff = [['id' => 1, 'subject' => 'service', 'name' => 'W', 'service_kind' => 'water', 'tax_rate' => 0, 'components' => [['id' => 1, 'name' => 'W', 'basis' => 'per_order', 'unit_price' => 100]]]];
    $discounts = [
        ['id' => 1, 'name' => 'A', 'kind' => 'discount', 'type' => 'percent', 'value' => 5, 'scope' => 'all', 'stackable' => false],
        ['id' => 2, 'name' => 'B', 'kind' => 'discount', 'type' => 'percent', 'value' => 15, 'scope' => 'all', 'stackable' => false],
    ];

    $result = (new PriceCalculator)->calculate(['subject' => 'service', 'service_kind' => 'water', 'at' => '2026-12-01'], $tariff, $discounts);

    expect($result['net'])->toBe(85.0);
});
