<?php

use App\Reporting\ReportQueryContext;

/**
 * Aggregates must come out the same on PostgreSQL (numeric as "20.0000000000") and SQLite (20).
 */
it('turns whole numbers into integers whatever the driver returns', function (mixed $raw, int|float|null $expected) {
    expect(ReportQueryContext::number($raw))->toBe($expected);
})->with([
    'pgsql avg' => ['20.0000000000000000', 20],
    'pgsql sum' => ['4.00', 4],
    'sqlite float' => [20.0, 20],
    'plain int' => [7, 7],
    'int string' => ['42', 42],
    'negative whole' => ['-3.0', -3],
    'fraction kept' => ['10.5', 10.5],
    'pgsql fraction' => ['14.5000', 14.5],
    'null' => [null, null],
]);
