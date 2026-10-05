<?php

namespace App\Reporting;

/**
 * The common result format. Every mode except "detail" returns it, so charts, the
 * table view, the dashboard widget and exports work on one shape: a pivot result
 * with rows = categories and one value column per series (no pivoted columns).
 */
final class ResultShape
{
    /**
     * @param  list<string>  $categories
     * @param  array<string, list<int|float|null>>  $series  name => values aligned with $categories
     * @param  list<int|float|null>|null  $grandTotal  per series; null entries when a total is meaningless
     */
    public static function flat(string $rowHeader, array $categories, array $series, ?array $grandTotal = null, bool $truncated = false, array $extra = []): array
    {
        $names = array_keys($series);
        $rows = [];

        foreach ($categories as $i => $category) {
            $total = array_map(fn ($name) => $series[$name][$i] ?? null, $names);
            $rows[] = ['keys' => [(string) $category], 'cells' => [$total], 'total' => $total];
        }

        return [
            'kind' => 'pivot',
            'row_headers' => [$rowHeader],
            'column_headers' => [],
            'value_labels' => $names,
            'columns' => [],
            'rows' => $rows,
            'column_totals' => [],
            'grand_total' => $grandTotal ?? array_map(fn ($name) => self::sum($series[$name]), $names),
            'series' => [
                'categories' => array_map('strval', $categories),
                'series' => array_map(fn ($name) => ['name' => $name, 'data' => array_values($series[$name])], $names),
            ],
            'truncated' => $truncated,
        ] + $extra;
    }

    private static function sum(array $values): int|float|null
    {
        $values = array_filter($values, fn ($v) => $v !== null);

        return $values === [] ? null : array_sum($values);
    }
}
