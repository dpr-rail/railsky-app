<?php

namespace App\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validates and normalizes a report definition (the JSON the designer stores)
 * against a Dataset. Every field reference must exist in the dataset; no raw
 * SQL fragment can pass through. The definition is mode-aware:
 *
 *   pivot         rows, columns, values, filters, sort, limit (top N, flat results only)
 *   detail        fields, filters, sort {field, dir}, limit
 *   distribution  field (numeric), group?, shape (histogram|boxplot), bins, filters
 *   timeseries    bucket, series [{label?, agg, field?, date_field, cumulative?, filters?}],
 *                 group?, derived [{label, minus: [i, j]}], filters
 *   kpi           value {agg, field?, label?}, compare? {date_field, period}, filters
 */
class ReportDefinitionValidator
{
    public const MODES = ['pivot', 'detail', 'distribution', 'timeseries', 'kpi'];

    public const AGGREGATES = ['count', 'count_distinct', 'sum', 'avg', 'min', 'max'];

    public const NUMERIC_ONLY = ['sum', 'avg'];

    public const BUCKETS = ['day', 'week', 'month', 'year'];

    /** All comparison operators (the relative date operators live in RelativeDateRange). */
    public const COMPARISON_OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'in', 'not_in', 'like', 'null', 'not_null', 'between'];

    /** Absolute comparisons on a date field; they compare whole days. */
    public const DATE_COMPARISONS = ['=', '!=', '>', '>=', '<', '<='];

    /**
     * Operators that make sense for a field type — the designer offers exactly these,
     * and the validator rejects the rest (e.g. "contains" on a date).
     *
     * @return list<string>
     */
    public static function operatorsFor(string $fieldType): array
    {
        return match ($fieldType) {
            Field::TYPE_DATE => [...self::DATE_COMPARISONS, 'between', 'null', 'not_null', ...RelativeDateRange::operators()],
            Field::TYPE_MEASURE => ['=', '!=', '>', '>=', '<', '<=', 'in', 'null', 'not_null'],
            Field::TYPE_BOOLEAN => ['=', 'null', 'not_null'],
            default => ['=', '!=', 'in', 'not_in', 'like', 'null', 'not_null'],
        };
    }

    public const PERIODS = ['last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'this_year'];

    /** @throws ValidationException */
    public function validate(array $definition, Dataset $dataset): array
    {
        $mode = $definition['mode'] ?? 'pivot';

        if (! in_array($mode, self::MODES, true)) {
            throw ValidationException::withMessages(['mode' => 'Unknown report mode.']);
        }

        $normalized = match ($mode) {
            'pivot' => $this->pivot($definition, $dataset),
            'detail' => $this->detail($definition, $dataset),
            'distribution' => $this->distribution($definition, $dataset),
            'timeseries' => $this->timeseries($definition, $dataset),
            'kpi' => $this->kpi($definition, $dataset),
        };

        return ['mode' => $mode] + $normalized;
    }

    private function pivot(array $definition, Dataset $dataset): array
    {
        $validated = Validator::make($definition, [
            'rows' => ['array', 'max:5'],
            'rows.*.field' => ['required', 'string'],
            'rows.*.bucket' => ['nullable', 'in:'.implode(',', self::BUCKETS)],
            'columns' => ['array', 'max:3'],
            'columns.*.field' => ['required', 'string'],
            'columns.*.bucket' => ['nullable', 'in:'.implode(',', self::BUCKETS)],
            'values' => ['array', 'max:6'],
            'values.*.field' => ['nullable', 'string'],
            'values.*.agg' => ['required', 'in:'.implode(',', self::AGGREGATES)],
            'values.*.label' => ['nullable', 'string', 'max:100'],
            'filters' => ['array', 'max:20'],
            'sort.by' => ['nullable', 'in:row,value'],
            'sort.dir' => ['nullable', 'in:asc,desc'],
            'limit' => ['nullable', 'integer', 'min:0', 'max:'.(int) config('reporting.max_rows', 10000)],
        ])->validate();

        $errors = [];

        foreach (['rows', 'columns'] as $axis) {
            foreach ($validated[$axis] ?? [] as $i => $dim) {
                $field = $dataset->field($dim['field']);

                if (! $field) {
                    $errors["{$axis}.{$i}.field"] = 'Unknown field.';
                } elseif (! empty($dim['bucket']) && $field->type !== Field::TYPE_DATE) {
                    $errors["{$axis}.{$i}.bucket"] = 'Buckets are only valid for date fields.';
                }
            }
        }

        foreach ($validated['values'] ?? [] as $i => $value) {
            $this->checkAggregate($dataset, $value, "values.{$i}", $errors);
        }

        $filters = $this->filters($definition['filters'] ?? [], $dataset, 'filters', $errors);

        if (! empty($validated['limit']) && ! empty($validated['columns'])) {
            $errors['limit'] = 'A top-N limit cannot be combined with column fields.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        foreach (['rows', 'columns', 'values'] as $list) {
            $validated[$list] = $this->ordered($validated[$list] ?? []);
        }

        return [
            'rows' => $validated['rows'],
            'columns' => $validated['columns'],
            'values' => $validated['values'] ?: [['agg' => 'count']],
            'filters' => $filters,
            'sort' => ($validated['sort'] ?? []) + ['by' => 'row', 'dir' => 'asc'],
            'limit' => (int) ($validated['limit'] ?? 0),
        ];
    }

    private function detail(array $definition, Dataset $dataset): array
    {
        $validated = Validator::make($definition, [
            'fields' => ['required', 'array', 'min:1', 'max:30'],
            'fields.*.field' => ['required', 'string'],
            'filters' => ['array', 'max:20'],
            'sort.field' => ['nullable', 'string'],
            'sort.dir' => ['nullable', 'in:asc,desc'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('reporting.max_detail_rows', 1000)],
        ])->validate();

        $errors = [];

        foreach ($validated['fields'] as $i => $f) {
            if (! $dataset->field($f['field'])) {
                $errors["fields.{$i}.field"] = 'Unknown field.';
            }
        }

        if (! empty($validated['sort']['field']) && ! $dataset->field($validated['sort']['field'])) {
            $errors['sort.field'] = 'Unknown field.';
        }

        $filters = $this->filters($definition['filters'] ?? [], $dataset, 'filters', $errors);

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'fields' => $this->ordered($validated['fields']),
            'filters' => $filters,
            'sort' => ['field' => $validated['sort']['field'] ?? null, 'dir' => $validated['sort']['dir'] ?? 'asc'],
            'limit' => (int) ($validated['limit'] ?? config('reporting.max_detail_rows', 1000)),
        ];
    }

    private function distribution(array $definition, Dataset $dataset): array
    {
        $validated = Validator::make($definition, [
            'field' => ['required', 'string'],
            'group.field' => ['nullable', 'string'],
            'shape' => ['nullable', 'in:histogram,boxplot'],
            'bins' => ['nullable', 'integer', 'min:2', 'max:50'],
            'filters' => ['array', 'max:20'],
        ])->validate();

        $errors = [];
        $field = $dataset->field($validated['field']);

        if (! $field || $field->type !== Field::TYPE_MEASURE) {
            $errors['field'] = 'A numeric field is required.';
        }

        if (! empty($validated['group']['field'])) {
            $group = $dataset->field($validated['group']['field']);

            if (! $group || $group->type === Field::TYPE_MEASURE) {
                $errors['group.field'] = 'Group by a category, date or yes/no field.';
            }
        }

        $filters = $this->filters($definition['filters'] ?? [], $dataset, 'filters', $errors);

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'field' => $validated['field'],
            'group' => ! empty($validated['group']['field']) ? ['field' => $validated['group']['field']] : null,
            'shape' => $validated['shape'] ?? 'histogram',
            'bins' => (int) ($validated['bins'] ?? 10),
            'filters' => $filters,
        ];
    }

    private function timeseries(array $definition, Dataset $dataset): array
    {
        $validated = Validator::make($definition, [
            'bucket' => ['nullable', 'in:'.implode(',', self::BUCKETS)],
            'series' => ['required', 'array', 'min:1', 'max:6'],
            'series.*.label' => ['nullable', 'string', 'max:100'],
            'series.*.agg' => ['required', 'in:'.implode(',', self::AGGREGATES)],
            'series.*.field' => ['nullable', 'string'],
            'series.*.date_field' => ['required', 'string'],
            'series.*.cumulative' => ['nullable', 'boolean'],
            'series.*.filters' => ['nullable', 'array', 'max:10'],
            'group.field' => ['nullable', 'string'],
            'derived' => ['nullable', 'array', 'max:3'],
            'derived.*.label' => ['nullable', 'string', 'max:100'],
            'derived.*.minus' => ['required', 'array', 'size:2'],
            'derived.*.minus.*' => ['integer', 'min:0'],
            'filters' => ['array', 'max:20'],
        ])->validate();

        $errors = [];
        $series = $this->ordered($validated['series']);

        foreach ($series as $i => &$s) {
            $this->checkAggregate($dataset, $s, "series.{$i}", $errors);
            $date = $dataset->field($s['date_field']);

            if (! $date || $date->type !== Field::TYPE_DATE) {
                $errors["series.{$i}.date_field"] = 'A date field is required.';
            }

            $s['cumulative'] = (bool) ($s['cumulative'] ?? false);

            if ($s['cumulative'] && ! in_array($s['agg'], ['count', 'sum'], true)) {
                $errors["series.{$i}.cumulative"] = 'Only count and sum can be cumulative.';
            }

            $s['filters'] = $this->filters($definition['series'][$i]['filters'] ?? [], $dataset, "series.{$i}.filters", $errors);
        }
        unset($s);

        $group = $validated['group']['field'] ?? null;

        if ($group !== null) {
            $groupField = $dataset->field($group);

            if (! $groupField || $groupField->type === Field::TYPE_MEASURE) {
                $errors['group.field'] = 'Split by a category, date or yes/no field.';
            } elseif (count($series) !== 1) {
                $errors['group.field'] = 'Splitting is only possible with exactly one series.';
            }
        }

        $derived = [];

        foreach ($this->ordered($validated['derived'] ?? []) as $i => $d) {
            [$a, $b] = array_values($d['minus']);

            if ($a === $b || ! isset($series[$a], $series[$b]) || $group !== null) {
                $errors["derived.{$i}.minus"] = 'Pick two different series.';

                continue;
            }

            $derived[] = ['label' => $d['label'] ?? null, 'minus' => [(int) $a, (int) $b]];
        }

        $filters = $this->filters($definition['filters'] ?? [], $dataset, 'filters', $errors);

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'bucket' => $validated['bucket'] ?? 'month',
            'series' => $series,
            'group' => $group !== null ? ['field' => $group] : null,
            'derived' => $derived,
            'filters' => $filters,
        ];
    }

    private function kpi(array $definition, Dataset $dataset): array
    {
        $validated = Validator::make($definition, [
            'value.agg' => ['required', 'in:'.implode(',', self::AGGREGATES)],
            'value.field' => ['nullable', 'string'],
            'value.label' => ['nullable', 'string', 'max:100'],
            'compare.date_field' => ['nullable', 'string'],
            'compare.period' => ['nullable', 'in:'.implode(',', self::PERIODS)],
            'filters' => ['array', 'max:20'],
        ])->validate();

        $errors = [];
        $this->checkAggregate($dataset, $validated['value'], 'value', $errors);

        $compare = null;

        if (! empty($validated['compare']['date_field']) || ! empty($validated['compare']['period'])) {
            $date = $dataset->field($validated['compare']['date_field'] ?? '');

            if (! $date || $date->type !== Field::TYPE_DATE) {
                $errors['compare.date_field'] = 'A date field is required for the comparison.';
            } elseif (empty($validated['compare']['period'])) {
                $errors['compare.period'] = 'A period is required for the comparison.';
            } else {
                $compare = ['date_field' => $date->key, 'period' => $validated['compare']['period']];
            }
        }

        $filters = $this->filters($definition['filters'] ?? [], $dataset, 'filters', $errors);

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return ['value' => $validated['value'], 'compare' => $compare, 'filters' => $filters];
    }

    /** @param  array<string, string>  $errors */
    private function checkAggregate(Dataset $dataset, array $value, string $path, array &$errors): void
    {
        $agg = $value['agg'];
        $field = isset($value['field']) ? $dataset->field($value['field']) : null;

        if ($agg !== 'count' && ! $field) {
            $errors["{$path}.field"] = 'A field is required for this aggregation.';
        } elseif (isset($value['field']) && ! $field) {
            $errors["{$path}.field"] = 'Unknown field.';
        } elseif ($field && in_array($agg, self::NUMERIC_ONLY, true) && $field->type !== Field::TYPE_MEASURE) {
            $errors["{$path}.agg"] = 'This aggregation needs a numeric field.';
        }
    }

    /**
     * Validate filters (shared by every mode) and return them normalized.
     *
     * @param  array<string, string>  $errors
     * @return list<array{field: string, op: string, value?: mixed}>
     */
    private function filters(mixed $filters, Dataset $dataset, string $path, array &$errors): array
    {
        if (! is_array($filters)) {
            $errors[$path] = 'Filters must be a list.';

            return [];
        }

        $clean = [];

        foreach (array_values($filters) as $i => $filter) {
            $field = is_array($filter) && is_string($filter['field'] ?? null) ? $dataset->field($filter['field']) : null;
            $op = is_array($filter) ? ($filter['op'] ?? null) : null;

            if (! $field) {
                $errors["{$path}.{$i}.field"] = 'Unknown field.';

                continue;
            }

            if (! in_array($op, [...self::COMPARISON_OPERATORS, ...RelativeDateRange::operators()], true)) {
                $errors["{$path}.{$i}.op"] = 'Unknown operator.';

                continue;
            }

            if (! in_array($op, self::operatorsFor($field->type), true)) {
                $errors["{$path}.{$i}.op"] = 'This operator does not fit this field type.';

                continue;
            }

            $value = $filter['value'] ?? null;
            $relative = in_array($op, RelativeDateRange::operators(), true);
            $isDate = $field->type === Field::TYPE_DATE;

            if ($relative && RelativeDateRange::takesNumber($op)) {
                if (! RelativeDateRange::isValidNumber($op, $value)) {
                    $errors["{$path}.{$i}.value"] = in_array($op, RelativeDateRange::MONTHS, true)
                        ? 'A number of months (1–1200) is required.'
                        : 'A number of days (0–36500) is required.';
                }
            } elseif ($relative || in_array($op, ['null', 'not_null'], true)) {
                // no value needed
            } elseif ($op === 'between') {
                $from = is_array($value) ? $this->date($value[0] ?? null) : null;
                $to = is_array($value) ? $this->date($value[1] ?? null) : null;

                if (! $from || ! $to || $from > $to) {
                    $errors["{$path}.{$i}.value"] = 'A valid date range (from ≤ to) is required.';
                }
            } elseif ($value === null || $value === '') {
                $errors["{$path}.{$i}.value"] = 'A value is required.';
            } elseif (in_array($op, ['in', 'not_in'], true) && (! is_array($value) || $value === [] || count($value) > 500)) {
                $errors["{$path}.{$i}.value"] = 'A list of 1–500 values is required.';
            } elseif ($isDate && ! $this->date($value)) {
                $errors["{$path}.{$i}.value"] = 'A date (YYYY-MM-DD) is required.';
            } elseif ($field->type === Field::TYPE_MEASURE && ! $this->numeric($value)) {
                $errors["{$path}.{$i}.value"] = 'A numeric value is required.';
            }

            $clean[] = ['field' => $field->key, 'op' => $op, 'value' => $value];
        }

        return $clean;
    }

    /** validate() returns list items in rule order, not input order; restore it. */
    private function ordered(array $list): array
    {
        ksort($list);

        return array_values($list);
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
    }

    private function numeric(mixed $value): bool
    {
        return is_array($value)
            ? collect($value)->every(fn ($v) => is_numeric($v))
            : is_numeric($value);
    }
}
