<?php

namespace App\Reporting;

use App\Filament\Concerns\HasActiveDivisionScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class Dataset
{
    /**
     * @param  class-string<Model>  $modelClass
     * @param  class-string  $resourceClass
     * @param  Collection<string, Field>  $fields  keyed by Field::$key
     * @param  array<string, array{table: string, alias: string, parent_alias: string, foreign_key: string, owner_key: string, soft_deletes: bool}>  $joins  keyed by relation path (e.g. "supervisor.operationalDivision"), parents before children
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $modelClass,
        public readonly string $resourceClass,
        public readonly string $table,
        public readonly Collection $fields,
        public readonly array $joins = [],
    ) {}

    public function field(string $key): ?Field
    {
        return $this->fields->get($key);
    }

    /**
     * Base query with the Eloquent global scopes (e.g. soft deletes) and the
     * active-division scope applied, exactly like the resource list does.
     */
    public function baseQuery(): Builder
    {
        $query = ($this->modelClass)::query();

        if (in_array(HasActiveDivisionScope::class, class_uses_recursive($this->resourceClass), true)) {
            $query = $this->resourceClass::applyActiveDivisionScope($query);
        }

        return $query;
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'fields' => $this->fields->map->toArray()->values()->all(),
        ];
    }
}
