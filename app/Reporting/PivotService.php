<?php

namespace App\Reporting;

/**
 * Builds the pivot result (row/column matrix with exact totals) and the chart
 * series from the grouped aggregates of ReportQueryService. Totals come from
 * their own grouped queries, so non-additive aggregates (avg, min, max,
 * count distinct) are correct too.
 */
class PivotService
{
    private const SEP = "\x1F";

    public function __construct(
        private readonly ReportQueryService $queries,
        private readonly ReportDefinitionValidator $validator,
    ) {}

    /**
     * @return array{
     *   row_headers: list<string>, column_headers: list<string>, value_labels: list<string>,
     *   columns: list<list<string>>,
     *   rows: list<array{keys: list<string>, cells: list<list<int|float|null>>, total: list<int|float|null>}>,
     *   column_totals: list<list<int|float|null>>, grand_total: list<int|float|null>,
     *   series: array{categories: list<string>, series: list<array{name: string, data: list<int|float|null>}>},
     *   truncated: bool
     * }
     */
    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);
        $rowDims = $definition['rows'];
        $colDims = $definition['columns'];
        $valueCount = count($definition['values']);

        $main = $this->queries->aggregate($dataset, $definition, array_merge($rowDims, $colDims), sortable: true);
        $rowCount = count($rowDims);
        $empty = (string) __('railsky.reports.empty_value');

        $cells = [];
        $rowKeys = [];
        $colKeys = [];

        foreach ($main['groups'] as $group) {
            $r = $this->key(array_slice($group['keys'], 0, $rowCount), $empty);
            $c = $this->key(array_slice($group['keys'], $rowCount), $empty);
            $rowKeys[$r['id']] = $r['parts'];
            $colKeys[$c['id']] = $c['parts'];
            $cells[$r['id']][$c['id']] = $group['values'];
        }

        // Column order: natural sort of the pivoted keys, capped.
        uksort($colKeys, 'strnatcasecmp');
        $maxColumns = (int) config('reporting.max_pivot_columns', 50);
        $truncated = $main['truncated'] || count($colKeys) > $maxColumns;
        $colKeys = array_slice($colKeys, 0, $maxColumns, true);

        $rowTotals = $colDims ? $this->totals($dataset, $definition, $rowDims, $empty) : null;
        $colTotals = $rowDims && $colDims ? $this->totals($dataset, $definition, $colDims, $empty) : null;
        $grand = $this->totals($dataset, $definition, [], $empty)[''] ?? array_fill(0, $valueCount, null);

        $blank = array_fill(0, $valueCount, null);
        $rows = [];

        foreach ($rowKeys as $rid => $parts) {
            $rowCells = [];

            foreach (array_keys($colKeys) as $cid) {
                $rowCells[] = $cells[$rid][$cid] ?? $blank;
            }

            $rows[] = [
                'keys' => $parts,
                'cells' => $rowCells,
                // Without pivoted columns the single cell already is the row total.
                'total' => $rowTotals ? ($rowTotals[$rid] ?? $blank) : ($rowCells[0] ?? $blank),
            ];
        }

        // Without pivoted columns there is exactly one internal (unnamed) column.
        $columns = $colDims ? array_values($colKeys) : [];

        if (! $colDims) {
            $columnTotals = [];
        } elseif (! $rowDims) {
            $columnTotals = $rows[0]['cells'] ?? [];
        } else {
            $columnTotals = array_map(fn ($cid) => $colTotals[$cid] ?? $blank, array_keys($colKeys));
        }

        return [
            'kind' => 'pivot',
            'row_headers' => array_slice($main['dimensions'], 0, $rowCount),
            'column_headers' => array_slice($main['dimensions'], $rowCount),
            'value_labels' => $main['value_labels'],
            'columns' => $columns,
            'rows' => $rows,
            'column_totals' => $columnTotals,
            'grand_total' => $grand,
            'series' => $this->series($rows, $columns, $main['value_labels']),
            'truncated' => $truncated,
        ];
    }

    /** Totals keyed by the same composite id used for rows/columns. */
    private function totals(Dataset $dataset, array $definition, array $dimensions, string $empty): array
    {
        $result = $this->queries->aggregate($dataset, $definition, $dimensions);
        $totals = [];

        foreach ($result['groups'] as $group) {
            $totals[$this->key($group['keys'], $empty)['id']] = $group['values'];
        }

        return $totals;
    }

    /** @return array{id: string, parts: list<string>} */
    private function key(array $keys, string $empty): array
    {
        $parts = array_map(fn ($k) => $k ?? $empty, $keys);

        return ['id' => implode(self::SEP, $parts), 'parts' => $parts];
    }

    /**
     * One series per pivoted column (and per value if several), categories are
     * the row labels. Without pivoted columns: one series per value.
     */
    private function series(array $rows, array $columns, array $valueLabels): array
    {
        $categories = array_map(fn ($row) => implode(' / ', $row['keys']), $rows);
        $series = [];

        if ($columns === []) {
            foreach ($valueLabels as $v => $label) {
                $series[] = ['name' => $label, 'data' => array_map(fn ($row) => $row['total'][$v], $rows)];
            }

            return ['categories' => $categories, 'series' => $series];
        }

        foreach ($columns as $c => $parts) {
            foreach ($valueLabels as $v => $label) {
                $name = implode(' / ', $parts).(count($valueLabels) > 1 ? " — {$label}" : '');
                $series[] = ['name' => $name, 'data' => array_map(fn ($row) => $row['cells'][$c][$v], $rows)];
            }
        }

        return ['categories' => $categories, 'series' => $series];
    }
}
