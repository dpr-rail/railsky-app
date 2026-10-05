<?php

namespace App\Reporting;

use Illuminate\Support\Facades\DB;

/**
 * Distribution mode: a histogram (equal-width classes) or a box plot (min, Q1,
 * median, Q3, max) of one numeric field, optionally split by a group field, both
 * computed from the raw values in the database.
 */
class DistributionService
{
    private const MAX_GROUPS = 8;

    public function __construct(private readonly ReportDefinitionValidator $validator) {}

    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);

        return $definition['shape'] === 'boxplot'
            ? $this->boxplot($dataset, $definition)
            : $this->histogram($dataset, $definition);
    }

    private function histogram(Dataset $dataset, array $definition): array
    {
        $field = $dataset->field($definition['field']);

        $stats = new ReportQueryContext($dataset);
        $stats->filters($definition['filters']);
        $col = $stats->column($field->key);
        $row = (array) $stats->query->selectRaw("min({$col}) as lo, max({$col}) as hi, count({$col}) as n")->toBase()->first();

        $header = $field->label;
        $countLabel = (string) __('railsky.pages.report_builder.agg.count');

        if ((int) $row['n'] === 0) {
            return ResultShape::flat($header, [], [$countLabel => []]);
        }

        $bins = $definition['bins'];
        $lo = (float) $row['lo'];
        $hi = (float) $row['hi'];
        $width = ($hi - $lo) / $bins;

        if ($width <= 0) {
            $bins = 1;
            $width = 1.0;
        }

        $ctx = new ReportQueryContext($dataset);
        $ctx->filters($definition['filters']);
        $col = $ctx->column($field->key);
        $loSql = sprintf('%.10F', $lo);
        $widthSql = sprintf('%.10F', $width);
        $last = $bins - 1;
        $bin = $ctx->driver() === 'sqlite'
            ? "min(cast(({$col} - {$loSql}) / {$widthSql} as integer), {$last})"
            : "least(floor(({$col} - {$loSql}) / {$widthSql}), {$last})::int";

        $selects = [DB::raw("{$bin} as bin"), DB::raw('count(*) as n')];
        $groupBy = [DB::raw($bin)];

        if ($definition['group']) {
            $groupExpr = $ctx->dimension($definition['group']['field']);
            $selects[] = DB::raw("{$groupExpr} as g");
            $groupBy[] = DB::raw($groupExpr);
        }

        $ctx->query->whereNotNull($dataset->field($field->key)->qualified());
        $ctx->query->select($selects);

        foreach ($groupBy as $expr) {
            $ctx->query->groupBy($expr);
        }

        $rows = $ctx->query->toBase()->get();

        $categories = [];

        for ($i = 0; $i < $bins; $i++) {
            $categories[] = $this->number($lo + $i * $width).' – '.$this->number($lo + ($i + 1) * $width);
        }

        $empty = (string) __('railsky.reports.empty_value');
        $series = [];

        foreach ($rows as $r) {
            $name = $definition['group'] ? (($r->g ?? null) !== null ? (string) $r->g : $empty) : $countLabel;
            $series[$name] ??= array_fill(0, $bins, 0);
            $series[$name][(int) $r->bin] += (int) $r->n;
        }

        $truncated = false;

        if (count($series) > self::MAX_GROUPS) {
            uasort($series, fn ($a, $b) => array_sum($b) <=> array_sum($a));
            $series = array_slice($series, 0, self::MAX_GROUPS, true);
            $truncated = true;
        }

        ksort($series, SORT_NATURAL | SORT_FLAG_CASE);

        return ResultShape::flat($header, $categories, $series ?: [$countLabel => array_fill(0, $bins, 0)], null, $truncated);
    }

    private function boxplot(Dataset $dataset, array $definition): array
    {
        $field = $dataset->field($definition['field']);
        $ctx = new ReportQueryContext($dataset);
        $ctx->filters($definition['filters']);
        $col = $ctx->column($field->key);
        $ctx->query->whereNotNull($field->qualified());

        $groupExpr = $definition['group'] ? $ctx->dimension($definition['group']['field']) : null;
        $stats = ['min', 'q1', 'median', 'q3', 'max'];
        $groups = [];

        if ($ctx->driver() === 'pgsql') {
            $selects = [
                DB::raw("min({$col}) as s_min"),
                DB::raw("percentile_cont(0.25) within group (order by {$col}) as s_q1"),
                DB::raw("percentile_cont(0.5) within group (order by {$col}) as s_median"),
                DB::raw("percentile_cont(0.75) within group (order by {$col}) as s_q3"),
                DB::raw("max({$col}) as s_max"),
                DB::raw('count(*) as n'),
            ];

            if ($groupExpr) {
                $selects[] = DB::raw("{$groupExpr} as g");
                $ctx->query->groupBy(DB::raw($groupExpr));
            }

            foreach ($ctx->query->select($selects)->toBase()->get() as $r) {
                $groups[$r->g ?? ''] = ['n' => (int) $r->n] + array_combine($stats, array_map(fn ($s) => ReportQueryContext::number($r->{"s_{$s}"}), $stats));
            }
        } else {
            // No ordered-set aggregates (SQLite, used by the test suite): compute from the raw values.
            $selects = [DB::raw("{$col} as v")];

            if ($groupExpr) {
                $selects[] = DB::raw("{$groupExpr} as g");
            }

            $values = [];

            foreach ($ctx->query->select($selects)->limit((int) config('reporting.max_rows', 10000))->toBase()->get() as $r) {
                $values[$r->g ?? ''][] = (float) $r->v;
            }

            foreach ($values as $key => $list) {
                sort($list);
                $groups[$key] = [
                    'n' => count($list), 'min' => $list[0], 'q1' => $this->percentile($list, 0.25), 'median' => $this->percentile($list, 0.5),
                    'q3' => $this->percentile($list, 0.75), 'max' => $list[count($list) - 1],
                ];
            }
        }

        $empty = (string) __('railsky.reports.empty_value');
        $labelOf = fn ($key) => $definition['group'] ? ($key === '' ? $empty : (string) $key) : $field->label;

        uasort($groups, fn ($a, $b) => $b['n'] <=> $a['n']);
        $truncated = count($groups) > self::MAX_GROUPS;
        $groups = array_slice($groups, 0, self::MAX_GROUPS, true);
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        $series = [];

        foreach ($stats as $stat) {
            $series[(string) __('railsky.pages.report_builder.stat.'.$stat)] = array_map(fn ($g) => $g[$stat] === null ? null : round((float) $g[$stat], 4), array_values($groups));
        }

        return ResultShape::flat(
            $definition['group'] ? $dataset->field($definition['group']['field'])->label : $field->label,
            array_map($labelOf, array_keys($groups)),
            $series,
            array_fill(0, count($stats), null),
            $truncated,
            ['boxplot' => true],
        );
    }

    /** Linear-interpolated percentile (matches PostgreSQL percentile_cont) on a sorted list. */
    private function percentile(array $sorted, float $p): float
    {
        $rank = $p * (count($sorted) - 1);
        $lower = (int) floor($rank);
        $upper = (int) ceil($rank);

        return $sorted[$lower] + ($sorted[$upper] - $sorted[$lower]) * ($rank - $lower);
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
