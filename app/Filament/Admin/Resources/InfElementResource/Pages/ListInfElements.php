<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use App\Models\InfElementType;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class ListInfElements extends ListRecords
{
    protected static string $resource = InfElementResource::class;

    protected string $view = 'filament.admin.resources.inf-element-resource.pages.list-inf-elements';

    /**
     * IDs of the element types currently visible in the table.
     *
     * @var array<int>
     */
    public array $visibleTypes = [];

    /**
     * Hierarchical tree of element types for the filter sidebar.
     *
     * @var array<int, array>
     */
    public array $elementTypesTree = [];

    public function mount(): void
    {
        parent::mount();

        $this->elementTypesTree = $this->buildElementTypesTree();
        $this->visibleTypes = InfElementType::query()->pluck('id')->toArray();
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if ($query instanceof Builder) {
            $query->whereIn('element_type_id', $this->visibleTypes);
        }

        return $query;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    /**
     * Build the hierarchical tree of active element types for the filter sidebar.
     */
    protected function buildElementTypesTree(): array
    {
        $types = InfElementType::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $typesById = $types->keyBy('id');

        $tree = [];
        foreach ($types as $type) {
            if ($type->parent_id === null) {
                $tree[] = $this->buildTypeNode($type, $typesById);
            }
        }

        return $tree;
    }

    protected function buildTypeNode(InfElementType $type, Collection $typesById): array
    {
        $children = $typesById->filter(fn (InfElementType $t) => $t->parent_id === $type->id)
            ->map(fn (InfElementType $child) => $this->buildTypeNode($child, $typesById))
            ->values()
            ->toArray();

        return [
            'id' => $type->id,
            'name' => $type->name,
            'color' => $type->color ?? '#6b7280',
            'children' => $children,
        ];
    }

    /**
     * Whether every descendant (and the node itself) is currently visible.
     */
    public function isNodeFullyVisible(array $node): bool
    {
        return empty(array_diff($this->flattenNodeIds($node), $this->visibleTypes));
    }

    /**
     * Whether at least one descendant (or the node itself) is currently visible.
     */
    public function isNodePartiallyVisible(array $node): bool
    {
        return count(array_intersect($this->flattenNodeIds($node), $this->visibleTypes)) > 0;
    }

    protected function flattenNodeIds(array $node): array
    {
        $ids = [$node['id']];

        foreach ($node['children'] as $child) {
            $ids = array_merge($ids, $this->flattenNodeIds($child));
        }

        return $ids;
    }

    public function toggleElementType(int $typeId, bool $enable): void
    {
        $type = InfElementType::with('descendants')->find($typeId);

        if (! $type) {
            return;
        }

        $ids = $type->getDescendantIds();

        if ($enable) {
            $this->visibleTypes = array_values(array_unique(array_merge($this->visibleTypes, $ids)));
        } else {
            $this->visibleTypes = array_values(array_diff($this->visibleTypes, $ids));
        }

        $this->resetTable();
    }

    public function showAllElementTypes(): void
    {
        $this->visibleTypes = InfElementType::query()->pluck('id')->toArray();
        $this->resetTable();
    }

    public function hideAllElementTypes(): void
    {
        $this->visibleTypes = [];
        $this->resetTable();
    }
}
