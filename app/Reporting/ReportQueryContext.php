<?php

namespace App\Reporting;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * One query under construction for one dataset: the scoped base query plus lazy
 * joins, and the only place that turns registry fields into SQL. Identifiers
 * only ever come from the Dataset; every filter value is a bound parameter.
 * All report modes (pivot, detail, distribution, time series, KPI) build on it.
 */
final class ReportQueryContext
{
    public readonly Builder $query;

    private readonly object $grammar;

    private readonly string $driver;

    /** @var array<string, true> */
    private array $joined = [];

    public function __construct(public readonly Dataset $dataset)
    {
        $this->query = $dataset->baseQuery();
        $this->grammar = $this->query->getQuery()->getGrammar();
        $this->driver = $this->query->getConnection()->getDriverName();
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function field(string $key): Field
    {
        return $this->dataset->field($key) ?? throw new \InvalidArgumentException("Unknown field [{$key}].");
    }

    /** Wrapped, qualified column of a field (joins its relation chain first). */
    public function column(string $fieldKey): string
    {
        $field = $this->field($fieldKey);
        $this->ensureJoin($field->relation);

        return $this->grammar->wrap($field->qualified());
    }

    /** Group-by expression of a dimension, optionally bucketed (date fields). */
    public function dimension(string $fieldKey, ?string $bucket = null): string
    {
        return $this->bucketExpression($this->column($fieldKey), $bucket);
    }

    public function aggregate(string $agg, ?string $fieldKey): string
    {
        $column = $fieldKey !== null ? $this->column($fieldKey) : '*';

        return match ($agg) {
            'count' => $fieldKey !== null ? "count({$column})" : 'count(*)',
            'count_distinct' => "count(distinct {$column})",
            'sum' => "sum({$column})",
            'avg' => "avg({$column})",
            'min' => "min({$column})",
            'max' => "max({$column})",
        };
    }

    public function bucketExpression(string $column, ?string $bucket): string
    {
        if ($this->driver === 'sqlite') {
            return match ($bucket) {
                'day' => "strftime('%Y-%m-%d', {$column})",
                'week' => "date({$column}, '-6 days', 'weekday 1')",
                'month' => "strftime('%Y-%m', {$column})",
                'year' => "strftime('%Y', {$column})",
                default => "cast({$column} as text)",
            };
        }

        return match ($bucket) {
            'day' => "to_char(date_trunc('day', {$column}), 'YYYY-MM-DD')",
            'week' => "to_char(date_trunc('week', {$column}), 'YYYY-MM-DD')",
            'month' => "to_char(date_trunc('month', {$column}), 'YYYY-MM')",
            'year' => "to_char(date_trunc('year', {$column}), 'YYYY')",
            default => "{$column}::text",
        };
    }

    /** @param  list<array{field: string, op: string, value?: mixed}>  $filters */
    public function filters(array $filters): self
    {
        foreach ($filters as $filter) {
            $this->filter($filter);
        }

        return $this;
    }

    public function filter(array $filter): self
    {
        $field = $this->field($filter['field']);
        $this->ensureJoin($field->relation);

        $column = $field->qualified();
        $value = $filter['value'] ?? null;

        // Relative date operators (date fields only; validated) become a concrete [from, to) range.
        if (in_array($filter['op'], RelativeDateRange::operators(), true)) {
            [$from, $to] = RelativeDateRange::resolve($filter['op'], $value !== null ? (int) $value : null, CarbonImmutable::today());
            $from && $this->query->where($column, '>=', $from->toDateString());
            $to && $this->query->where($column, '<', $to->toDateString());

            return $this;
        }

        // Absolute comparisons on a date field compare whole days, so they also work for timestamp columns.
        if ($field->type === Field::TYPE_DATE && in_array($filter['op'], ReportDefinitionValidator::DATE_COMPARISONS, true)) {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            $next = $day->addDay()->toDateString();
            $day = $day->toDateString();

            match ($filter['op']) {
                '=' => $this->query->where($column, '>=', $day)->where($column, '<', $next),
                '!=' => $this->query->where(fn ($q) => $q->where($column, '<', $day)->orWhere($column, '>=', $next)),
                '<' => $this->query->where($column, '<', $day),
                '<=' => $this->query->where($column, '<', $next),
                '>' => $this->query->where($column, '>=', $next),
                '>=' => $this->query->where($column, '>=', $day),
            };

            return $this;
        }

        if ($filter['op'] === 'between') {
            $this->query->where($column, '>=', $value[0])
                ->where($column, '<', CarbonImmutable::createFromFormat('!Y-m-d', $value[1])->addDay()->toDateString());

            return $this;
        }

        match ($filter['op']) {
            'null' => $this->query->whereNull($column),
            'not_null' => $this->query->whereNotNull($column),
            'in' => $this->query->whereIn($column, $value),
            // "is none of" keeps records that have no value at all, as one would expect
            'not_in' => $this->query->where(fn ($q) => $q->whereNotIn($column, $value)->orWhereNull($column)),
            'like' => $this->contains($filter['field'], (string) $value),
            default => $this->query->where($column, $filter['op'], $field->type === Field::TYPE_BOOLEAN ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : $value),
        };

        return $this;
    }

    /**
     * Case-insensitive "contains". % and _ in the term are matched literally; the ESCAPE clause is
     * explicit because only PostgreSQL treats the backslash as the escape character by default.
     */
    public function contains(string $fieldKey, string $term): self
    {
        $column = $this->column($fieldKey);
        $operator = $this->driver === 'pgsql' ? 'ilike' : 'like';
        $this->query->whereRaw("{$column} {$operator} ? escape '\\'", ['%'.addcslashes($term, '%_\\').'%']);

        return $this;
    }

    /** Restrict a date field to [from, to) — used for KPI period comparison. */
    public function between(string $fieldKey, CarbonImmutable $from, CarbonImmutable $to): self
    {
        $field = $this->field($fieldKey);
        $this->ensureJoin($field->relation);
        $this->query->where($field->qualified(), '>=', $from->toDateString())->where($field->qualified(), '<', $to->toDateString());

        return $this;
    }

    public static function number(mixed $value): int|float|null
    {
        if ($value === null) {
            return null;
        }

        // PostgreSQL returns numeric aggregates as "20.0000000000", SQLite as 20: normalise whole
        // numbers to int so results (and exports) do not depend on the database driver.
        if (is_float($value) || str_contains((string) $value, '.')) {
            $float = (float) $value;

            return abs($float) < 1e15 && floor($float) === $float ? (int) $float : $float;
        }

        return (int) $value;
    }

    /** Joins are added lazily, parents first (a relation path like "a.b" needs "a"). */
    private function ensureJoin(?string $path): void
    {
        if ($path === null || isset($this->joined[$path])) {
            return;
        }

        if (str_contains($path, '.')) {
            $this->ensureJoin(substr($path, 0, (int) strrpos($path, '.')));
        }

        $join = $this->dataset->joins[$path];
        $this->query->leftJoin("{$join['table']} as {$join['alias']}", function ($clause) use ($join) {
            $clause->on("{$join['alias']}.{$join['owner_key']}", '=', "{$join['parent_alias']}.{$join['foreign_key']}");

            if ($join['soft_deletes']) {
                $clause->whereNull("{$join['alias']}.deleted_at");
            }
        });
        $this->joined[$path] = true;
    }
}
