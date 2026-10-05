<?php

namespace App\Reporting;

/**
 * A selectable column of a report dataset. $key is what report definitions
 * reference ("status" or "relation.column"); it is always resolved against the
 * registry, never taken as raw SQL.
 */
final class Field
{
    public const TYPE_DIMENSION = 'dimension';

    public const TYPE_MEASURE = 'measure';

    public const TYPE_DATE = 'date';

    public const TYPE_BOOLEAN = 'boolean';

    public function __construct(
        public readonly string $key,
        public readonly string $table,
        public readonly string $column,
        public readonly string $label,
        public readonly string $type,
        public readonly ?string $relation = null,
        public readonly ?string $group = null,
    ) {}

    public function qualified(): string
    {
        return $this->table.'.'.$this->column;
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'relation' => $this->relation,
            'group' => $this->group,
        ];
    }
}
