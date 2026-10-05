<?php

namespace App\Reporting;

use Illuminate\Support\Facades\DB;

/**
 * Detail mode: individual records with freely chosen fields (also from joined
 * tables), filters, sorting and a row limit. Not a pivot-shaped result.
 */
class DetailService
{
    public function __construct(private readonly ReportDefinitionValidator $validator) {}

    /** @return array{kind: string, headers: list<string>, types: list<string>, records: list<list<mixed>>, truncated: bool} */
    public function run(Dataset $dataset, array $definition): array
    {
        $definition = $this->validator->validate($definition, $dataset);
        $ctx = new ReportQueryContext($dataset);

        $selects = [];
        $fields = [];

        foreach ($definition['fields'] as $i => $f) {
            $fields[$i] = $ctx->field($f['field']);
            $selects[] = DB::raw($ctx->column($f['field'])." as c{$i}");
        }

        $ctx->query->select($selects);
        $ctx->filters($definition['filters']);

        $sortField = $definition['sort']['field'] ?? $definition['fields'][0]['field'];
        $ctx->query->orderByRaw($ctx->column($sortField).' '.($definition['sort']['dir'] === 'desc' ? 'desc' : 'asc'));

        $limit = $definition['limit'];
        $rows = $ctx->query->limit($limit + 1)->toBase()->get();
        $truncated = $rows->count() > $limit;

        $records = $rows->take($limit)->map(function ($row) use ($fields) {
            $row = (array) $row;

            return array_map(function ($i) use ($row, $fields) {
                $value = $row["c{$i}"];

                return match (true) {
                    $value === null => null,
                    $fields[$i]->type === Field::TYPE_MEASURE => ReportQueryContext::number($value),
                    $fields[$i]->type === Field::TYPE_BOOLEAN => (bool) $value,
                    $fields[$i]->type === Field::TYPE_DATE => substr((string) $value, 0, 10),
                    default => (string) $value,
                };
            }, array_keys($fields));
        })->values()->all();

        return [
            'kind' => 'detail',
            'headers' => array_map(fn (Field $f) => $f->label, $fields),
            'types' => array_map(fn (Field $f) => $f->type, $fields),
            'records' => $records,
            'truncated' => $truncated,
        ];
    }
}
