<?php

namespace App\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Time-series mode (no pivot): several series on one shared time axis, each with
 * its own date field, aggregation, filters and optional running total. Gaps are
 * filled (0 for count/sum, empty for avg/min/max) so cumulative lines stay
 * continuous. Burn-up and burn-down are just two cumulative series (scope vs.
 * done) plus an optional derived "remaining" series.
 */
class TimeSeriesService
{
    private const MAX_GROUPS = 8;

    public function __construct(
        private readonly ReportDefinitionValidator $validator,
        private readonly ReportQueryService $queries,
    ) {}

    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);
        $bucket = $definition['bucket'];
        $group = $definition['group']['field'] ?? null;

        /** @var list<array{name: string, additive: bool, cumulative: bool, points: array<string, int|float|null>}> $raw */
        $raw = [];
        $truncated = false;

        foreach ($definition['series'] as $s) {
            $filters = array_merge($definition['filters'], $s['filters']);
            $points = $this->points($dataset, $s, $bucket, $filters, $group);
            $name = $this->name($dataset, $s);
            $additive = in_array($s['agg'], ['count', 'count_distinct', 'sum'], true);

            if ($group === null) {
                $raw[] = ['name' => $name, 'additive' => $additive, 'cumulative' => $s['cumulative'], 'points' => $points[''] ?? []];

                continue;
            }

            // Split by group: one series per group value, strongest groups first.
            uasort($points, fn ($a, $b) => array_sum($b) <=> array_sum($a));

            if (count($points) > self::MAX_GROUPS) {
                $points = array_slice($points, 0, self::MAX_GROUPS, true);
                $truncated = true;
            }

            ksort($points, SORT_NATURAL | SORT_FLAG_CASE);
            $empty = (string) __('railsky.reports.empty_value');

            foreach ($points as $key => $p) {
                $raw[] = ['name' => $key === '' ? $empty : (string) $key, 'additive' => $additive, 'cumulative' => $s['cumulative'], 'points' => $p];
            }
        }

        $axis = $this->axis($raw, $bucket);
        $series = [];
        $grand = [];

        foreach ($raw as $r) {
            $values = [];
            $running = 0;

            foreach ($axis as $label) {
                $v = $r['points'][$label] ?? ($r['additive'] ? 0 : null);

                if ($r['cumulative']) {
                    $running += $v ?? 0;
                    $v = $running;
                }

                $values[] = $v;
            }

            $series[$r['name']] = $values;
            $grand[] = $r['cumulative'] ? ($values ? end($values) : 0) : ($r['additive'] ? array_sum($values) : null);
        }

        foreach ($definition['derived'] as $d) {
            [$a, $b] = $d['minus'];
            $names = array_keys($series);
            $label = $d['label'] ?: $names[$a].' − '.$names[$b];
            $series[$label] = array_map(fn ($x, $y) => $x === null || $y === null ? null : $x - $y, $series[$names[$a]], $series[$names[$b]]);
            $grand[] = null;
        }

        $dateLabel = $dataset->field($definition['series'][0]['date_field'])->label;

        return ResultShape::flat($dateLabel, $axis, $series, $grand, $truncated, ['bucket' => $bucket]);
    }

    /**
     * Aggregated value per bucket, keyed by group value ('' when not split).
     *
     * @return array<string, array<string, int|float|null>>
     */
    private function points(Dataset $dataset, array $s, string $bucket, array $filters, ?string $group): array
    {
        $ctx = new ReportQueryContext($dataset);
        $dateExpr = $ctx->dimension($s['date_field'], $bucket);
        $selects = [DB::raw("{$dateExpr} as b"), DB::raw($ctx->aggregate($s['agg'], $s['field'] ?? null).' as v')];
        $groupBy = [DB::raw($dateExpr)];

        if ($group !== null) {
            $groupExpr = $ctx->dimension($group);
            $selects[] = DB::raw("{$groupExpr} as g");
            $groupBy[] = DB::raw($groupExpr);
        }

        $ctx->query->select($selects)->whereNotNull($dataset->field($s['date_field'])->qualified());
        $ctx->filters($filters);

        foreach ($groupBy as $expr) {
            $ctx->query->groupBy($expr);
        }

        $out = [];

        foreach ($ctx->query->toBase()->get() as $r) {
            $out[$group !== null ? (string) ($r->g ?? '') : ''][(string) $r->b] = ReportQueryContext::number($r->v);
        }

        return $out;
    }

    /** Continuous list of bucket labels between the earliest and latest data point of all series. */
    private function axis(array $raw, string $bucket): array
    {
        $labels = collect($raw)->flatMap(fn ($r) => array_keys($r['points']))->unique()->sort()->values();

        if ($labels->isEmpty()) {
            return [];
        }

        $cursor = $this->parse($labels->first(), $bucket);
        $end = $this->parse($labels->last(), $bucket);
        $max = (int) config('reporting.max_time_points', 1000);
        $axis = [];

        while ($cursor <= $end) {
            $axis[] = $this->format($cursor, $bucket);
            $cursor = match ($bucket) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonthNoOverflow(),
                'year' => $cursor->addYear(),
            };

            if (count($axis) > $max) {
                throw ValidationException::withMessages(['bucket' => __('railsky.pages.report_builder.too_many_points', ['max' => $max])]);
            }
        }

        return $axis;
    }

    private function parse(string $label, string $bucket): CarbonImmutable
    {
        return match ($bucket) {
            'month' => CarbonImmutable::createFromFormat('Y-m-d', $label.'-01')->startOfDay(),
            'year' => CarbonImmutable::createFromFormat('Y-m-d', $label.'-01-01')->startOfDay(),
            default => CarbonImmutable::createFromFormat('Y-m-d', $label)->startOfDay(),
        };
    }

    private function format(CarbonImmutable $date, string $bucket): string
    {
        return match ($bucket) {
            'month' => $date->format('Y-m'),
            'year' => $date->format('Y'),
            default => $date->format('Y-m-d'),
        };
    }

    private function name(Dataset $dataset, array $s): string
    {
        $label = ! empty($s['label']) ? $s['label'] : $this->queries->valueLabel($dataset, $s);

        return $label;
    }
}
