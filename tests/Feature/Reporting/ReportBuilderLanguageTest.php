<?php

use App\Models\SavedReport;
use App\Reporting\RelativeDateRange;
use App\Reporting\ReportDefinitionValidator;
use Illuminate\Support\Arr;

/**
 * The designer reads its texts client-side from railsky.pages.report_builder (passed as `t`).
 * A missing key is not a PHP error but a JS error in the browser, so these tests check the
 * keys the views and the script actually use against both languages.
 */
function reportBuilderTexts(string $locale): array
{
    return trans('railsky.pages.report_builder', [], $locale);
}

/** @return list<string> top-level keys used as t.<key> / this.t.<key> in the designer's views and script */
function usedTextKeys(): array
{
    $sources = [
        resource_path('views/filament/admin/pages/report-builder.blade.php'),
        resource_path('js/reporting/chart.js'),
    ];
    $keys = [];

    foreach ($sources as $file) {
        preg_match_all('/(?<![\w$.\'"])t\.([a-z][a-z_]*)|this\.t\.([a-z][a-z_]*)/', file_get_contents($file), $m);
        $keys = array_merge($keys, array_filter($m[1]), array_filter($m[2]));
    }

    return array_values(array_unique($keys));
}

it('has every text key the designer uses, in German and English', function (string $locale) {
    $texts = reportBuilderTexts($locale);
    $missing = array_values(array_filter(usedTextKeys(), fn ($key) => ! array_key_exists($key, $texts)));

    expect($missing)->toBe([]);
})->with(['de', 'en']);

it('labels every operator, in the field-type fitting wording', function (string $locale) {
    $texts = reportBuilderTexts($locale);
    $all = array_unique([...ReportDefinitionValidator::COMPARISON_OPERATORS, ...RelativeDateRange::operators()]);

    foreach ($all as $op) {
        expect(Arr::get($texts['op'], $op))->toBeString("operator label {$op} ({$locale})");
    }

    // date fields word the comparisons differently ("on", "before", "between" …)
    foreach ([...ReportDefinitionValidator::DATE_COMPARISONS, 'between'] as $op) {
        expect($texts['op_date'][$op] ?? null)->toBeString("date operator label {$op} ({$locale})");
    }

    expect($texts['op_group'])->toHaveKeys(['date', 'compare', 'relative']);
})->with(['de', 'en']);

it('translates every zone title, mode and chart type used by the designer', function (string $locale) {
    $texts = reportBuilderTexts($locale);
    $designerModes = ['pivot', 'detail', 'distribution', 'timeseries', 'kpi'];

    foreach ($designerModes as $mode) {
        expect($texts['mode'][$mode] ?? null)->toBeString()
            ->and($texts['mode_hint'][$mode] ?? null)->toBeString()
            ->and($texts['zone_title'][$mode] ?? null)->toBeArray();
    }

    foreach (SavedReport::CHART_TYPES as $type) {
        expect($texts['chart'][$type] ?? null)->toBeString("chart type {$type} ({$locale})");
    }
})->with(['de', 'en']);

it('offers every date comparison the validator accepts in the date operator list of the designer', function () {
    $blade = file_get_contents(resource_path('views/filament/admin/pages/report-builder.blade.php'));

    // The date select lists its operators explicitly (in a readable order); it must cover all of them.
    foreach ([...ReportDefinitionValidator::DATE_COMPARISONS, 'between', 'null', 'not_null'] as $op) {
        expect($blade)->toContain("'{$op}'");
    }

    preg_match("/foreach \\(\\[('=', '!=', '<'[^\\]]*)\\] as \\\$o\\)/", $blade, $m);
    $listed = array_map(fn ($x) => trim($x, " '"), explode(',', $m[1] ?? ''));

    expect($listed)->toEqualCanonicalizing([...ReportDefinitionValidator::DATE_COMPARISONS, 'between', 'null', 'not_null']);
});
