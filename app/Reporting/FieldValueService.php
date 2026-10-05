<?php

namespace App\Reporting;

use Illuminate\Support\Facades\DB;

/**
 * The distinct values of a category field (with record counts), for the designer's
 * value picker. Reads through the dataset's scoped base query, so it only ever shows
 * values from records the user may see (division scope, soft deletes), and only for
 * fields the registry exposes (blocked columns never appear).
 */
class FieldValueService
{
    /**
     * @return array{values: list<array{v: string, n: int}>, more: bool}
     */
    public function distinct(Dataset $dataset, string $fieldKey, string $search = '', ?int $limit = null): array
    {
        $field = $dataset->field($fieldKey);

        if (! $field || $field->type !== Field::TYPE_DIMENSION) {
            throw new \InvalidArgumentException('Values can only be listed for category fields.');
        }

        $limit ??= (int) config('reporting.max_picker_values', 200);
        $ctx = new ReportQueryContext($dataset);
        $column = $ctx->column($fieldKey);
        $text = $ctx->dimension($fieldKey);

        $ctx->query->whereNotNull($field->qualified());

        if ($search !== '') {
            $ctx->contains($fieldKey, $search);
        }

        $rows = $ctx->query
            ->select(DB::raw("{$text} as v"), DB::raw('count(*) as n'))
            ->groupBy(DB::raw($column))
            ->orderByDesc('n')
            ->orderBy('v')
            ->limit($limit + 1)
            ->toBase()
            ->get();

        return [
            'values' => $rows->take($limit)->map(fn ($r) => ['v' => (string) $r->v, 'n' => (int) $r->n])->values()->all(),
            'more' => $rows->count() > $limit,
        ];
    }
}
