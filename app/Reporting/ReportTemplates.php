<?php

namespace App\Reporting;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Ready-made report templates shipped with the software. They are code, not
 * database rows: versioned with the app, identical on every installation, and
 * guarded by a test that runs each one against the real schema. A user opens a
 * template as an unsaved copy, adapts it and saves it as their own report.
 *
 * A template is only offered to a user if its dataset is available to them (module
 * enabled, permission granted) and its definition still validates — a template can
 * therefore never expose data the user could not build a report on themselves.
 * Names and descriptions live in lang files: railsky.report_templates.<key>.
 */
final class ReportTemplates
{
    public const CATEGORIES = ['personnel', 'infrastructure'];

    /** @return array<string, array{category: string, dataset: string, chart_type: string, definition: array}> keyed by template key */
    public static function definitions(): array
    {
        $count = ['agg' => 'count'];
        $active = ['field' => 'status', 'op' => '=', 'value' => 'active'];
        $openDefects = ['field' => 'status', 'op' => '=', 'value' => 'open'];

        $all = [
            // ── Personnel ────────────────────────────────────────────────────────────
            'employees_by_division' => ['personnel', 'employee', 'bar_horizontal', [
                'rows' => [['field' => 'operationalDivision.name']], 'values' => [$count], 'sort' => ['by' => 'value', 'dir' => 'desc'],
            ]],
            'employees_status_contract' => ['personnel', 'employee', 'stacked_bar', [
                'rows' => [['field' => 'status']], 'columns' => [['field' => 'contract_type']], 'values' => [$count],
            ]],
            'headcount_development' => ['personnel', 'employee', 'line', [
                'mode' => 'timeseries', 'bucket' => 'month',
                'series' => [
                    ['label' => 'lbl:entries', 'agg' => 'count', 'date_field' => 'entry_date', 'cumulative' => true],
                    ['label' => 'lbl:exits', 'agg' => 'count', 'date_field' => 'exit_date', 'cumulative' => true],
                ],
                'derived' => [['label' => 'lbl:headcount', 'minus' => [0, 1]]],
            ]],
            'weekly_hours_distribution' => ['personnel', 'employee', 'bar', [
                'mode' => 'distribution', 'field' => 'weekly_hours', 'bins' => 8, 'filters' => [$active],
            ]],
            'weekly_hours_by_division' => ['personnel', 'employee', 'boxplot', [
                'mode' => 'distribution', 'shape' => 'boxplot', 'field' => 'weekly_hours', 'group' => ['field' => 'operationalDivision.name'],
            ]],
            'functions_in_use' => ['personnel', 'employee_function_assignment', 'pie', [
                'rows' => [['field' => 'employeeFunction.name_de']], 'values' => [$count],
                'filters' => [['field' => 'is_active', 'op' => '=', 'value' => true]],
            ]],
            'qualifications_expiring' => ['personnel', 'employee_qualification', 'table', [
                'mode' => 'detail',
                'fields' => [['field' => 'employee.last_name'], ['field' => 'employee.first_name'], ['field' => 'competencyType.name_de'], ['field' => 'certificate_number'], ['field' => 'expiry_date']],
                'filters' => [['field' => 'expiry_date', 'op' => 'next_days', 'value' => 90]],
                'sort' => ['field' => 'expiry_date', 'dir' => 'asc'], 'limit' => 500,
            ]],
            'qualifications_by_type' => ['personnel', 'employee_qualification', 'treemap', [
                'rows' => [['field' => 'competencyType.category'], ['field' => 'competencyType.name_de']], 'values' => [$count],
            ]],
            'qualification_expiry_calendar' => ['personnel', 'employee_qualification', 'calendar', [
                'rows' => [['field' => 'expiry_date', 'bucket' => 'day']], 'values' => [$count],
                'filters' => [['field' => 'expiry_date', 'op' => 'from_today']],
            ]],
            'medical_examinations_due' => ['personnel', 'medical_examination', 'table', [
                'mode' => 'detail',
                'fields' => [['field' => 'employee.last_name'], ['field' => 'employee.first_name'], ['field' => 'medicalExaminationType.name_de'], ['field' => 'examination_date'], ['field' => 'next_examination_date'], ['field' => 'result']],
                'filters' => [['field' => 'next_examination_date', 'op' => 'next_days', 'value' => 60]],
                'sort' => ['field' => 'next_examination_date', 'dir' => 'asc'], 'limit' => 500,
            ]],
            'monitoring_by_cycle_status' => ['personnel', 'employee_monitoring', 'stacked_bar_horizontal', [
                'rows' => [['field' => 'monitoringCycle.name_de']], 'columns' => [['field' => 'status']], 'values' => [$count],
            ]],
            'monitoring_events_per_month' => ['personnel', 'employee_monitoring_event_execution', 'line', [
                'mode' => 'timeseries', 'bucket' => 'month',
                'series' => [
                    ['label' => 'lbl:planned', 'agg' => 'count', 'date_field' => 'planned_date'],
                    ['label' => 'lbl:done', 'agg' => 'count', 'date_field' => 'completed_at'],
                ],
            ]],
            // Burn-up of all monitoring events regardless of type (monitoring and training), cumulative per month:
            // what became due (scope), what has been planned so far, what is completed — and what is still open.
            'monitoring_events_burn_up' => ['personnel', 'employee_monitoring_event_execution', 'line', [
                'mode' => 'timeseries', 'bucket' => 'month',
                'series' => [
                    ['label' => 'lbl:due', 'agg' => 'count', 'date_field' => 'due_date', 'cumulative' => true],
                    ['label' => 'lbl:planned', 'agg' => 'count', 'date_field' => 'planned_date', 'cumulative' => true],
                    ['label' => 'lbl:done', 'agg' => 'count', 'date_field' => 'completed_at', 'cumulative' => true],
                ],
                'derived' => [['label' => 'lbl:open', 'minus' => [0, 2]]],
            ]],
            'suspensions_by_reason' => ['personnel', 'employee_suspension', 'funnel', [
                'rows' => [['field' => 'suspensionReason.name_de']], 'values' => [$count], 'sort' => ['by' => 'value', 'dir' => 'desc'],
            ]],
            'training_by_function_status' => ['personnel', 'training_assignment', 'stacked_bar', [
                'rows' => [['field' => 'targetFunction.name_de']], 'columns' => [['field' => 'status']], 'values' => [$count],
            ]],
            'kpi_active_employees' => ['personnel', 'employee', 'kpi', [
                'mode' => 'kpi', 'value' => $count, 'filters' => [$active],
            ]],
            'kpi_new_employees' => ['personnel', 'employee', 'kpi', [
                'mode' => 'kpi', 'value' => $count, 'compare' => ['date_field' => 'entry_date', 'period' => 'last_90_days'],
            ]],
            'kpi_expiring_qualifications' => ['personnel', 'employee_qualification', 'kpi', [
                'mode' => 'kpi', 'value' => $count, 'filters' => [['field' => 'expiry_date', 'op' => 'next_days', 'value' => 90]],
            ]],

            // ── Infrastructure ───────────────────────────────────────────────────────
            'defects_severity_status' => ['infrastructure', 'inf_defect', 'stacked_bar', [
                'rows' => [['field' => 'severity']], 'columns' => [['field' => 'status']], 'values' => [$count],
            ]],
            'defects_burn_up' => ['infrastructure', 'inf_defect', 'line', [
                'mode' => 'timeseries', 'bucket' => 'month',
                'series' => [
                    ['label' => 'lbl:recorded', 'agg' => 'count', 'date_field' => 'created_at', 'cumulative' => true],
                    ['label' => 'lbl:resolved', 'agg' => 'count', 'date_field' => 'resolved_at', 'cumulative' => true],
                ],
                'derived' => [['label' => 'lbl:open', 'minus' => [0, 1]]],
            ]],
            'top_lines_defects' => ['infrastructure', 'inf_defect', 'bar_horizontal', [
                'rows' => [['field' => 'line.name']], 'values' => [$count], 'filters' => [$openDefects],
                'sort' => ['by' => 'value', 'dir' => 'desc'], 'limit' => 10,
            ]],
            'defects_overdue' => ['infrastructure', 'inf_defect', 'table', [
                'mode' => 'detail',
                'fields' => [['field' => 'code'], ['field' => 'title'], ['field' => 'severity'], ['field' => 'line.name'], ['field' => 'due_date']],
                'filters' => [$openDefects, ['field' => 'due_date', 'op' => 'before_today']],
                'sort' => ['field' => 'due_date', 'dir' => 'asc'], 'limit' => 200,
            ]],
            'inspections_per_month' => ['infrastructure', 'inf_inspection_execution', 'bar', [
                'mode' => 'timeseries', 'bucket' => 'month',
                'series' => [
                    ['label' => 'lbl:planned', 'agg' => 'count', 'date_field' => 'planned_date'],
                    ['label' => 'lbl:done', 'agg' => 'count', 'date_field' => 'completed_at'],
                ],
            ]],
            'speed_restrictions_by_line' => ['infrastructure', 'inf_speed_restriction', 'bar', [
                'rows' => [['field' => 'line.name']], 'values' => [$count, ['agg' => 'avg', 'field' => 'speed_kmh']],
            ]],
            'speed_distribution' => ['infrastructure', 'inf_speed_restriction', 'bar', [
                'mode' => 'distribution', 'field' => 'speed_kmh', 'bins' => 10,
            ]],
            'level_crossings_by_line' => ['infrastructure', 'inf_level_crossing', 'stacked_bar', [
                'rows' => [['field' => 'line.name']], 'columns' => [['field' => 'traffic_load_category']], 'values' => [$count],
            ]],
            'level_crossings_inspection_overdue' => ['infrastructure', 'inf_level_crossing', 'table', [
                'mode' => 'detail',
                'fields' => [['field' => 'bu_number'], ['field' => 'designation'], ['field' => 'line.name'], ['field' => 'km_position'], ['field' => 'last_inspection_date']],
                'filters' => [['field' => 'last_inspection_date', 'op' => 'older_than_days', 'value' => 365]],
                'sort' => ['field' => 'last_inspection_date', 'dir' => 'asc'], 'limit' => 500,
            ]],
            'train_path_orders_per_month' => ['infrastructure', 'inf_train_path_order', 'stacked_area', [
                'mode' => 'timeseries', 'bucket' => 'month', 'group' => ['field' => 'status'],
                'series' => [['agg' => 'count', 'date_field' => 'requested_at']],
            ]],
            'train_paths_by_operator' => ['infrastructure', 'inf_train_path', 'bar', [
                'rows' => [['field' => 'railwayOperator.name']], 'values' => [$count, ['agg' => 'sum', 'field' => 'total_price']],
            ]],
            'kpi_open_defects' => ['infrastructure', 'inf_defect', 'kpi', [
                'mode' => 'kpi', 'value' => $count, 'filters' => [$openDefects],
            ]],
            'kpi_new_defects' => ['infrastructure', 'inf_defect', 'kpi', [
                'mode' => 'kpi', 'value' => $count, 'compare' => ['date_field' => 'created_at', 'period' => 'last_30_days'],
            ]],
        ];

        return array_map(
            fn (array $t) => ['category' => $t[0], 'dataset' => $t[1], 'chart_type' => $t[2], 'definition' => $t[3]],
            $all,
        );
    }

    /**
     * Templates the current user can use, with translated name/description.
     * Templates whose dataset is unavailable or whose definition no longer validates are left out.
     *
     * @return Collection<string, array{key: string, category: string, dataset: string, chart_type: string, mode: string, definition: array, name: string, description: string}>
     */
    public static function availableTo(DatasetRegistry $registry, ReportDefinitionValidator $validator): Collection
    {
        $templates = collect();

        foreach (self::definitions() as $key => $template) {
            $dataset = $registry->find($template['dataset']);

            if (! $dataset) {
                continue;
            }

            try {
                $definition = $validator->validate($template['definition'], $dataset);
            } catch (ValidationException) {
                continue;
            }

            // array_merge, not the + operator: the translated definition must override the raw one.
            $templates->put($key, array_merge($template, [
                'key' => $key,
                'mode' => $definition['mode'],
                'definition' => self::translateLabels($template['definition']),
                'name' => (string) __("railsky.report_templates.{$key}.name"),
                'description' => (string) __("railsky.report_templates.{$key}.description"),
            ]));
        }

        return $templates;
    }

    /** Series/derived labels written as "lbl:<key>" in the definitions become translated, editable text. */
    private static function translateLabels(array $definition): array
    {
        foreach (['series', 'derived'] as $list) {
            foreach ($definition[$list] ?? [] as $i => $item) {
                if (isset($item['label']) && str_starts_with($item['label'], 'lbl:')) {
                    $definition[$list][$i]['label'] = (string) __('railsky.report_templates.labels.'.substr($item['label'], 4));
                }
            }
        }

        return $definition;
    }
}
