<?php

namespace App\Reporting;

use Illuminate\Support\Facades\DB;

/**
 * Grouped-aggregate queries for the pivot mode (also used for its exact totals).
 * SQL building lives in ReportQueryContext; this class only assembles
 * select/group/order from a validated definition.
 */
class ReportQueryService
{
    public function __construct(private readonly ReportDefinitionValidator $validator) {}

    /**
     * @return array{
     *   dimensions: list<string>, value_labels: list<string>,
     *   groups: list<array{keys: list<string|null>, values: list<int|float|null>}>,
     *   truncated: bool
     * }
     */
    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);

        return $this->aggregate(
            $dataset,
            $definition,
            array_merge($definition['rows'], $definition['columns']),
            sortable: true,
        );
    }

    /**
     * Grouped aggregation over an arbitrary dimension list. Used by the pivot
     * service for the main result and for exact (non-additive) totals.
     *
     * @param  list<array{field: string, bucket?: ?string}>  $dimensions
     */
    public function aggregate(Dataset $dataset, array $definition, array $dimensions, bool $sortable = false): array
    {
        $ctx = new ReportQueryContext($dataset);
        $selects = [];
        $groupBy = [];

        foreach ($dimensions as $i => $dim) {
            $expr = $ctx->dimension($dim['field'], $dim['bucket'] ?? null);
            $selects[] = DB::raw("{$expr} as d{$i}");
            $groupBy[] = DB::raw($expr);
        }

        foreach ($definition['values'] as $i => $value) {
            $selects[] = DB::raw($ctx->aggregate($value['agg'], $value['field'] ?? null)." as v{$i}");
        }

        $ctx->query->select($selects);
        $ctx->filters($definition['filters']);

        foreach ($groupBy as $expr) {
            $ctx->query->groupBy($expr);
        }

        if ($sortable) {
            $this->applySort($ctx, $definition, count($dimensions), count($definition['columns']));
        } else {
            foreach (array_keys($dimensions) as $i) {
                $ctx->query->orderBy("d{$i}");
            }
        }

        $max = (int) config('reporting.max_rows', 10000);
        // A "top N" limit (flat results only, validated) is an intentional cut, not truncation.
        $topN = $sortable && ! empty($definition['limit']) ? min((int) $definition['limit'], $max) : null;
        $rows = $ctx->query->limit($topN ?? $max + 1)->toBase()->get();
        $truncated = $topN === null && $rows->count() > $max;

        $groups = $rows->take($topN ?? $max)->map(function ($row) use ($dimensions, $definition) {
            $row = (array) $row;

            return [
                'keys' => array_map(fn ($i) => $row["d{$i}"] !== null ? (string) $row["d{$i}"] : null, array_keys($dimensions)),
                'values' => array_map(fn ($i) => ReportQueryContext::number($row["v{$i}"]), array_keys($definition['values'])),
            ];
        })->values()->all();

        return [
            'dimensions' => array_map(fn ($d) => $dataset->field($d['field'])->label, $dimensions),
            'value_labels' => array_map(fn ($v) => $this->valueLabel($dataset, $v), $definition['values']),
            'groups' => $groups,
            'truncated' => $truncated,
        ];
    }

    private function applySort(ReportQueryContext $ctx, array $definition, int $dimensionCount, int $columnCount): void
    {
        $dir = ($definition['sort']['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        // Sorting by value only makes sense for a flat (non-pivoted) result.
        if (($definition['sort']['by'] ?? 'row') === 'value' && $columnCount === 0) {
            $ctx->query->orderBy('v0', $dir);

            return;
        }

        for ($i = 0; $i < $dimensionCount; $i++) {
            $ctx->query->orderBy("d{$i}");
        }
    }

    public function valueLabel(Dataset $dataset, array $value): string
    {
        if (! empty($value['label'])) {
            return $value['label'];
        }

        $agg = (string) __('railsky.pages.report_builder.agg.'.$value['agg']);
        $field = isset($value['field']) ? $dataset->field($value['field']) : null;

        return $field ? "{$agg} ({$field->label})" : $agg;
    }
}
