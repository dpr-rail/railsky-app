<?php

namespace App\Reporting;

use App\Services\ModuleAccessService;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Hybrid dataset registry: datasets are derived from the Filament panel
 * resources the current user may view (canViewAny() already covers module,
 * feature and Spatie permission gating), columns come from the database
 * schema, and the columns of related tables are joined in automatically along
 * belongsTo relations (many-to-one, so rows are never multiplied), up to
 * `reporting.max_join_depth` levels. config/reporting.php adds blocked
 * columns/models and can pin a model's joinable relations explicitly.
 *
 * A related table is only joinable if the user could open it as a dataset
 * themselves (or it has no resource at all, e.g. a plain lookup table) — a
 * report can therefore never reach data the user may not see directly.
 */
class DatasetRegistry
{
    /** @var array<string, array{resource: class-string, model: class-string<Model>}>|null */
    private ?array $index = null;

    /** @var array<class-string<Model>, bool>|null model => viewable (only models that have a resource) */
    private ?array $modelAccess = null;

    /** @var array<string, Dataset> */
    private array $built = [];

    /** @var array<string, array> */
    private array $columnCache = [];

    public function __construct(private readonly ModuleAccessService $modules) {}

    /** @return Collection<string, Dataset> */
    public function all(): Collection
    {
        return collect($this->index())
            ->keys()
            ->map(fn (string $key) => $this->find($key))
            ->filter()
            ->sortBy('label')
            ->values()
            ->keyBy('key');
    }

    public function find(string $key): ?Dataset
    {
        if (isset($this->built[$key])) {
            return $this->built[$key];
        }

        $entry = $this->index()[$key] ?? null;

        return $entry ? $this->built[$key] = $this->build($key, $entry['resource'], $entry['model']) : null;
    }

    public function forget(): void
    {
        $this->index = $this->modelAccess = null;
        $this->built = $this->columnCache = [];
    }

    /**
     * Cheap pass over all panel resources: which ones may the user view, and
     * which models have a resource at all (for the join access rule).
     *
     * @return array<string, array{resource: class-string, model: class-string<Model>}>
     */
    private function index(): array
    {
        if ($this->index !== null) {
            return $this->index;
        }

        $this->index = [];
        $this->modelAccess = [];

        foreach (Filament::getPanels() as $panel) {
            foreach ($panel->getResources() as $resource) {
                try {
                    $model = $resource::getModel();
                    $viewable = (bool) $resource::canViewAny();
                } catch (\Throwable) {
                    continue;
                }

                $this->modelAccess[$model] = ($this->modelAccess[$model] ?? false) || $viewable;

                if (! $viewable || in_array($model, config('reporting.blocked_models', []), true)) {
                    continue;
                }

                $key = Str::snake(class_basename($model));
                $this->index[$key] ??= ['resource' => $resource, 'model' => $model];
            }
        }

        return $this->index;
    }

    /** @param class-string<Model> $modelClass */
    private function build(string $key, string $resource, string $modelClass): ?Dataset
    {
        $model = new $modelClass;
        $table = $model->getTable();

        if (! Schema::hasTable($table)) {
            return null;
        }

        $override = config("reporting.datasets.{$modelClass}", []);
        $fields = $this->columnsFor($table, $table, $override['blocked'] ?? [], null, null);
        $joins = [];
        $this->collectJoins($model, $table, '', null, 1, $fields, $joins);

        if ($fields->isEmpty()) {
            return null;
        }

        return new Dataset(
            key: $key,
            label: $this->label('report_tables', $table, $this->resourceLabel($resource, $modelClass)),
            modelClass: $modelClass,
            resourceClass: $resource,
            table: $table,
            fields: $fields,
            joins: $joins,
        );
    }

    /**
     * Depth-first walk over belongsTo relations, appending joins (parents before
     * children) and the related tables' fields.
     *
     * @param  Collection<string, Field>  $fields
     * @param  array<string, array>  $joins
     */
    private function collectJoins(Model $model, string $parentAlias, string $parentPath, ?string $parentGroup, int $depth, Collection $fields, array &$joins): void
    {
        if ($depth > (int) config('reporting.max_join_depth', 2)) {
            return;
        }

        foreach ($this->belongsToRelations($model) as $name => $relation) {
            $related = $relation->getRelated();
            $relatedClass = get_class($related);

            if (! $this->joinable($relatedClass) || ! Schema::hasTable($related->getTable())) {
                continue;
            }

            $path = $parentPath === '' ? $name : "{$parentPath}.{$name}";
            $alias = 'j'.(count($joins) + 1);
            $group = ($parentGroup ? $parentGroup.' › ' : '').Str::headline($name);

            $joins[$path] = [
                'table' => $related->getTable(),
                'alias' => $alias,
                'parent_alias' => $parentAlias,
                'foreign_key' => $relation->getForeignKeyName(),
                'owner_key' => $relation->getOwnerKeyName(),
                'soft_deletes' => in_array(SoftDeletes::class, class_uses_recursive($relatedClass), true)
                    && Schema::hasColumn($related->getTable(), 'deleted_at'),
            ];

            // The raw foreign key (e.g. "line_id") is noise once the related table's own fields are joined in.
            $fields->forget($parentPath === '' ? $relation->getForeignKeyName() : "{$parentPath}.{$relation->getForeignKeyName()}");

            $blocked = config("reporting.datasets.{$relatedClass}.blocked", []);

            foreach ($this->columnsFor($related->getTable(), $alias, $blocked, $path, $group) as $field) {
                $fields->put($field->key, $field);
            }

            // Self-references (employee → supervisor → supervisor) are fine: max_join_depth bounds the walk.
            $this->collectJoins($related, $alias, $path, $group, $depth + 1, $fields, $joins);
        }
    }

    /**
     * belongsTo relations of a model: the explicit config list if given, otherwise
     * every public, parameterless method declared on the model that returns BelongsTo.
     *
     * @return array<string, BelongsTo>
     */
    private function belongsToRelations(Model $model): array
    {
        $explicit = config('reporting.datasets.'.get_class($model).'.relations');
        $names = $explicit ?? $this->declaredBelongsToMethods($model);
        $relations = [];

        foreach ($names as $name) {
            try {
                $relation = $model->{$name}();
            } catch (\Throwable) {
                continue;
            }

            if ($relation instanceof BelongsTo && ! $relation instanceof MorphTo) {
                $relations[$name] = $relation;
            }
        }

        return $relations;
    }

    /** @return list<string> */
    private function declaredBelongsToMethods(Model $model): array
    {
        $names = [];

        foreach ((new ReflectionClass($model))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $type = $method->getReturnType();

            if ($method->isStatic()
                || $method->getNumberOfRequiredParameters() > 0
                || str_starts_with($method->getDeclaringClass()->getName(), 'Illuminate\\')
                || ! $type instanceof ReflectionNamedType
                || ! is_a($type->getName(), BelongsTo::class, true)
                || is_a($type->getName(), MorphTo::class, true)) {
                continue;
            }

            $names[] = $method->getName();
        }

        return $names;
    }

    /**
     * Related models are joinable unless blocked, or backed by a resource the user may not view
     * (reference data listed in reporting.joinable_without_permission is exempt).
     */
    private function joinable(string $modelClass): bool
    {
        if (in_array($modelClass, config('reporting.blocked_models', []), true)) {
            return false;
        }

        if (in_array($modelClass, config('reporting.joinable_without_permission', []), true)) {
            return true;
        }

        $this->index();

        return $this->modelAccess[$modelClass] ?? true;
    }

    /** @return Collection<string, Field> */
    private function columnsFor(string $table, string $alias, array $blocked, ?string $relationPath, ?string $group): Collection
    {
        $blocked = array_merge(config('reporting.blocked_columns', []), $blocked);
        $fields = collect();

        foreach ($this->columns($table) as $column) {
            $name = $column['name'];

            if ($this->isBlocked($name, $blocked)) {
                continue;
            }

            $type = $this->fieldType($name, $column['type_name'], (string) ($column['type'] ?? ''));

            if ($type === null) {
                continue;
            }

            $key = $relationPath ? "{$relationPath}.{$name}" : $name;
            $label = $this->label('report_fields', "{$table}.{$name}", Str::headline($name));

            $fields->put($key, new Field(
                key: $key,
                table: $alias,
                column: $name,
                label: $group ? "{$group} › {$label}" : $label,
                type: $type,
                relation: $relationPath,
                group: $group,
            ));
        }

        return $fields;
    }

    private function columns(string $table): array
    {
        return $this->columnCache[$table] ??= Schema::getColumns($table);
    }

    private function isBlocked(string $name, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    private function fieldType(string $name, string $sqlType, string $fullType = ''): ?string
    {
        return match (true) {
            in_array($sqlType, ['json', 'jsonb', 'bytea', 'text'], true) => null,
            $name === 'id' => null,
            // SQLite (test suite) reports booleans as tinyint(1) and timestamps as datetime.
            in_array($sqlType, ['bool', 'boolean'], true), $sqlType === 'tinyint' && str_contains($fullType, '(1)') => Field::TYPE_BOOLEAN,
            in_array($sqlType, ['date', 'datetime', 'timestamp', 'timestamptz'], true) => Field::TYPE_DATE,
            str_ends_with($name, '_id') => Field::TYPE_DIMENSION,
            in_array($sqlType, ['int2', 'int4', 'int8', 'smallint', 'integer', 'bigint', 'numeric', 'float4', 'float8', 'decimal'], true) => Field::TYPE_MEASURE,
            default => Field::TYPE_DIMENSION,
        };
    }

    /**
     * Name of a data source: the resource's own (already translated) plural label, so the report builder speaks
     * the same language as the menu; a readable class name only if a resource has none.
     */
    private function resourceLabel(string $resource, string $modelClass): string
    {
        try {
            $label = (string) $resource::getPluralModelLabel();
        } catch (\Throwable) {
            $label = '';
        }

        return $label !== '' ? $label : Str::headline(class_basename($modelClass));
    }

    /** Translation key railsky.<group>.<key> with fallback to a readable default. */
    private function label(string $group, string $key, string $fallback): string
    {
        $path = "railsky.{$group}.{$key}";
        $translated = __($path);

        return is_string($translated) && $translated !== $path ? $translated : $fallback;
    }
}
