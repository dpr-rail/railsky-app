<?php

namespace App\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * KPI mode: one aggregated number, optionally compared with the previous period
 * (same length), e.g. "records created in the last 30 days vs. the 30 days before".
 */
class KpiService
{
    public function __construct(
        private readonly ReportDefinitionValidator $validator,
        private readonly ReportQueryService $queries,
    ) {}

    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);
        $value = $definition['value'];
        $label = $this->queries->valueLabel($dataset, $value);

        if (! $definition['compare']) {
            $current = $this->measure($dataset, $definition, $value, null);

            return ResultShape::flat($label, [(string) __('railsky.pages.report_builder.total')], [$label => [$current]], [$current], false, [
                'kpi' => ['label' => $label, 'value' => $current, 'previous' => null, 'delta' => null, 'delta_pct' => null, 'period' => null],
            ]);
        }

        [$currentRange, $previousRange] = $this->ranges($definition['compare']['period'], CarbonImmutable::today());
        $dateField = $definition['compare']['date_field'];
        $current = $this->measure($dataset, $definition, $value, [$dateField, ...$currentRange]);
        $previous = $this->measure($dataset, $definition, $value, [$dateField, ...$previousRange]);
        $delta = $current !== null && $previous !== null ? $current - $previous : null;
        $pct = $delta !== null && $previous != 0 ? round($delta / abs($previous) * 100, 1) : null;

        return ResultShape::flat(
            $label,
            [(string) __('railsky.pages.report_builder.current'), (string) __('railsky.pages.report_builder.previous')],
            [$label => [$current, $previous]],
            [$current],
            false,
            ['kpi' => ['label' => $label, 'value' => $current, 'previous' => $previous, 'delta' => $delta, 'delta_pct' => $pct, 'period' => $definition['compare']['period']]],
        );
    }

    /** @param  array{0: string, 1: CarbonImmutable, 2: CarbonImmutable}|null  $range */
    private function measure(Dataset $dataset, array $definition, array $value, ?array $range): int|float|null
    {
        $ctx = new ReportQueryContext($dataset);
        $ctx->filters($definition['filters']);

        if ($range) {
            $ctx->between($range[0], $range[1], $range[2]);
        }

        $row = (array) $ctx->query->select(DB::raw($ctx->aggregate($value['agg'], $value['field'] ?? null).' as v'))->toBase()->first();

        return ReportQueryContext::number($row['v'] ?? null);
    }

    /**
     * [current, previous] as [from, to) ranges. "Month/year to date" compare against
     * the same number of elapsed days of the previous month/year.
     *
     * @return array{0: array{0: CarbonImmutable, 1: CarbonImmutable}, 1: array{0: CarbonImmutable, 1: CarbonImmutable}}
     */
    private function ranges(string $period, CarbonImmutable $today): array
    {
        $tomorrow = $today->addDay();

        if (preg_match('/^last_(\d+)_days$/', $period, $m)) {
            $n = (int) $m[1];

            return [[$tomorrow->subDays($n), $tomorrow], [$tomorrow->subDays(2 * $n), $tomorrow->subDays($n)]];
        }

        $start = $period === 'this_month' ? $today->startOfMonth() : $today->startOfYear();
        $previousStart = $period === 'this_month' ? $start->subMonthNoOverflow() : $start->subYear();
        $elapsedDays = (int) $start->diffInDays($tomorrow);

        return [[$start, $tomorrow], [$previousStart, $previousStart->addDays($elapsedDays)]];
    }
}
