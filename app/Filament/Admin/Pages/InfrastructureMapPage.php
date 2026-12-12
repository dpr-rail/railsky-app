<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\BelongsToInfrastructureModule;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfDefect;
use App\Models\InfDefectSeverityType;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use App\Models\InfLine;
use App\Models\InfSpeedRestriction;
use App\Services\InfLineAccessService;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class InfrastructureMapPage extends Page
{
    use BelongsToInfrastructureModule, HasModuleAccess {
        BelongsToInfrastructureModule::shouldRegisterNavigation insteadof HasModuleAccess;
    }

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.admin.pages.infrastructure-map-page';

    public ?InfLine $activeLine = null;

    public string $mapMode = 'geographic'; // 'geographic', 'schematic', or 'geometric'

    public array $visibleTypes = [];

    public array $visibleEnumFilters = []; // ['typeId_attrCode_value' => true]

    public ?array $selectedElement = null;

    public bool $showDefects = false;

    public bool $showHistoricalDefects = false;

    // Computed data for view
    public array $elementTypesTree = [];

    public array $mapDataCache = [];

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-map';
    }

    public function mount(): void
    {
        // Get active line from global session
        $lineAccessService = app(InfLineAccessService::class);
        $this->activeLine = $lineAccessService->getActiveLine();

        if (! $this->activeLine) {
            return;
        }

        // Default: show all active types for the current map mode
        $this->visibleTypes = $this->getTypesForCurrentMapMode();

        // Build element types tree filtered by map mode
        $this->elementTypesTree = $this->buildElementTypesTree();

        // Load map data immediately
        $this->mapDataCache = $this->getMapData();
    }

    /**
     * Get the visibility column name for the current map mode.
     */
    protected function getMapModeVisibilityColumn(): string
    {
        return match ($this->mapMode) {
            'geographic' => 'show_on_geographic',
            'schematic' => 'show_on_schematic',
            'geometric' => 'show_on_geometric',
            default => 'show_on_schematic',
        };
    }

    /**
     * Get all active type IDs that are visible for the current map mode.
     */
    protected function getTypesForCurrentMapMode(): array
    {
        return InfElementType::where('is_active', true)
            ->where($this->getMapModeVisibilityColumn(), true)
            ->pluck('id')
            ->toArray();
    }

    /**
     * Build hierarchical tree of element types with enum attributes.
     * Only shows types that are visible for the current map mode.
     * Only shows enum values that are actually used by elements on the current line.
     */
    protected function buildElementTypesTree(): array
    {
        $visibilityColumn = $this->getMapModeVisibilityColumn();

        $types = InfElementType::where('is_active', true)
            ->where($visibilityColumn, true)
            ->with(['typeAttributes' => function ($query) {
                $query->where('data_type', 'enum')
                    ->whereNotNull('enum_options')
                    ->orderBy('display_order');
            }])
            ->orderBy('sort_order')
            ->get();

        // Get actual enum values used on this line
        $usedEnumValues = $this->getUsedEnumValues();

        $tree = [];
        $typesById = $types->keyBy('id');

        // First pass: build root nodes
        foreach ($types as $type) {
            if ($type->parent_id === null) {
                $tree[] = $this->buildTypeNode($type, $typesById, $usedEnumValues);
            }
        }

        return $tree;
    }

    /**
     * Get all enum values actually used by elements on the current line.
     * Returns: ['typeId_attrCode' => ['value1' => count, 'value2' => count]]
     */
    protected function getUsedEnumValues(): array
    {
        if (! $this->activeLine) {
            return [];
        }

        $usedValues = [];

        // Get all elements on this line with their attribute values
        $elements = InfElement::where('line_id', $this->activeLine->id)
            ->with(['attributeValues.attribute'])
            ->get();

        foreach ($elements as $element) {
            foreach ($element->attributeValues as $attrValue) {
                if ($attrValue->attribute &&
                    $attrValue->attribute->data_type === 'enum' &&
                    $attrValue->value_string
                ) {
                    $key = "{$element->element_type_id}_{$attrValue->attribute->attribute_code}";
                    if (! isset($usedValues[$key])) {
                        $usedValues[$key] = [];
                    }
                    if (! isset($usedValues[$key][$attrValue->value_string])) {
                        $usedValues[$key][$attrValue->value_string] = 0;
                    }
                    $usedValues[$key][$attrValue->value_string]++;
                }
            }
        }

        return $usedValues;
    }

    protected function buildTypeNode(InfElementType $type, Collection $typesById, array $usedEnumValues): array
    {
        $children = $typesById->filter(fn ($t) => $t->parent_id === $type->id);

        // Build enum attribute children for leaf nodes (types without type-children)
        $enumChildren = [];
        if ($children->isEmpty() && $type->typeAttributes->isNotEmpty()) {
            foreach ($type->typeAttributes as $attr) {
                if ($attr->data_type === 'enum' && $attr->enum_options) {
                    $key = "{$type->id}_{$attr->attribute_code}";
                    $usedForThisAttr = $usedEnumValues[$key] ?? [];

                    // Only include enum group if there are actual values used
                    if (! empty($usedForThisAttr)) {
                        $enumValueNodes = [];
                        foreach ($attr->enum_options as $opt) {
                            $count = $usedForThisAttr[$opt['value']] ?? 0;
                            if ($count > 0) {
                                $label = $opt['label_'.app()->getLocale()] ?? $opt['label_de'] ?? $opt['value'];
                                $enumValueNodes[] = [
                                    'id' => "enumval_{$type->id}_{$attr->attribute_code}_{$opt['value']}",
                                    'type_id' => $type->id,
                                    'attr_code' => $attr->attribute_code,
                                    'attr_value' => $opt['value'],
                                    'name' => "{$label} ({$count})",
                                    'is_enum_value' => true,
                                    'color' => $type->color ?? '#6b7280',
                                    'count' => $count,
                                    'children' => [],
                                ];
                            }
                        }

                        if (! empty($enumValueNodes)) {
                            $enumChildren[] = [
                                'id' => "enum_{$type->id}_{$attr->attribute_code}",
                                'type_id' => $type->id,
                                'attr_code' => $attr->attribute_code,
                                'name' => $attr->label,
                                'is_enum_group' => true,
                                'color' => $type->color ?? '#6b7280',
                                'children' => $enumValueNodes,
                            ];
                        }
                    }
                }
            }
        }

        $typeChildren = $children->map(fn ($child) => $this->buildTypeNode($child, $typesById, $usedEnumValues))->values()->toArray();

        return [
            'id' => $type->id,
            'name' => $type->name,
            'color' => $type->color ?? '#6b7280',
            'icon' => $type->icon,
            'has_enum_filters' => ! empty($enumChildren),
            'children' => array_merge($typeChildren, $enumChildren),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.pages.map.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.pages.map.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public function getElements(): Collection
    {
        if (! $this->activeLine) {
            return collect();
        }

        // Get type IDs that are visible for the current map mode
        $visibilityColumn = match ($this->mapMode) {
            'geographic' => 'show_on_geographic',
            'schematic' => 'show_on_schematic',
            'geometric' => 'show_on_geometric',
            default => 'show_on_schematic',
        };

        $typeIdsForMode = InfElementType::where('is_active', true)
            ->where($visibilityColumn, true)
            ->pluck('id')
            ->toArray();

        // Intersect with user-selected visible types
        $effectiveTypeIds = array_intersect($this->visibleTypes, $typeIdsForMode);

        $query = InfElement::where('line_id', $this->activeLine->id)
            ->whereIn('element_type_id', $effectiveTypeIds)
            ->with(['elementType', 'attributeValues.attribute'])
            ->orderBy('km_from');

        if ($this->mapMode === 'geographic') {
            $query->whereNotNull('latitude')->whereNotNull('longitude');
        }

        $elements = $query->get();

        // Apply enum filters if any are set
        if (! empty($this->visibleEnumFilters)) {
            $elements = $elements->filter(function ($element) {
                // Group filters by type_id and attr_code
                $filtersByType = [];
                foreach ($this->visibleEnumFilters as $filterKey => $enabled) {
                    if (! $enabled) {
                        continue;
                    }

                    // Parse filter key: "typeId_attrCode_value"
                    $parts = explode('_', $filterKey, 3);
                    if (count($parts) === 3) {
                        [$typeId, $attrCode, $value] = $parts;
                        $filtersByType[(int) $typeId][$attrCode][] = $value;
                    }
                }

                // If no filters for this element's type, show it
                if (! isset($filtersByType[$element->element_type_id])) {
                    return true;
                }

                // Check if element matches any of the enabled enum values
                foreach ($filtersByType[$element->element_type_id] as $attrCode => $allowedValues) {
                    $attrValue = $element->attributeValues
                        ->first(fn ($v) => $v->attribute?->attribute_code === $attrCode);

                    if ($attrValue && in_array($attrValue->value_string, $allowedValues)) {
                        return true;
                    }
                }

                return false;
            });
        }

        return $elements;
    }

    public function getSpeedRestrictions(): Collection
    {
        if (! $this->activeLine) {
            return collect();
        }

        return InfSpeedRestriction::where('line_id', $this->activeLine->id)
            ->where('status', 'active')
            ->orderBy('km_from')
            ->get();
    }

    /**
     * Get elements grouped by geometric layer for the track geometry plan.
     * Returns elements grouped by: gradient, curvature, cant
     */
    public function getGeometricLayerData(): array
    {
        if (! $this->activeLine) {
            return ['gradient' => [], 'curvature' => [], 'cant' => []];
        }

        // Get types that have a geometric layer assigned
        $geometricTypes = InfElementType::where('is_active', true)
            ->where('show_on_geometric', true)
            ->whereNotNull('geometric_layer')
            ->get()
            ->keyBy('id');

        if ($geometricTypes->isEmpty()) {
            return ['gradient' => [], 'curvature' => [], 'cant' => []];
        }

        // Get elements for these types
        $elements = InfElement::where('line_id', $this->activeLine->id)
            ->whereIn('element_type_id', $geometricTypes->keys()->toArray())
            ->with(['elementType', 'attributeValues.attribute'])
            ->orderBy('km_from')
            ->get();

        // Group by layer
        $layers = [
            'gradient' => [],
            'curvature' => [],
            'cant' => [],
        ];

        foreach ($elements as $element) {
            $type = $geometricTypes->get($element->element_type_id);
            if (! $type || ! $type->geometric_layer) {
                continue;
            }

            $layer = $type->geometric_layer;
            if (! isset($layers[$layer])) {
                continue;
            }

            // Extract all attribute values as key-value pairs
            $attrs = $element->attributeValues
                ->mapWithKeys(fn ($v) => [$v->attribute?->attribute_code => $v->value_decimal ?? $v->value_integer ?? $v->value_string])
                ->toArray();

            $elementData = [
                'id' => $element->id,
                'code' => $element->code,
                'name' => $element->name,
                'type_code' => $type->code,
                'type_name' => $type->name,
                'color' => $type->color ?? '#3b82f6',
                'km_from' => (float) $element->km_from,
                'km_to' => $element->km_to ? (float) $element->km_to : null,
                'is_point' => $type->is_point_element,
            ];

            // Add layer-specific attributes
            if ($layer === 'gradient') {
                $elementData['gradient_start'] = isset($attrs['gradient_start_permille']) ? (float) $attrs['gradient_start_permille'] : null;
                $elementData['gradient_end'] = isset($attrs['gradient_end_permille']) ? (float) $attrs['gradient_end_permille'] : null;
                $elementData['radius'] = isset($attrs['radius_m']) ? (float) $attrs['radius_m'] : null;
            } elseif ($layer === 'curvature') {
                $elementData['curve_type'] = $attrs['curve_type'] ?? null;
                $elementData['radius'] = isset($attrs['radius_m']) ? (float) $attrs['radius_m'] : null;
                $elementData['direction'] = $attrs['direction'] ?? null;
            } elseif ($layer === 'cant') {
                $elementData['cant_mm'] = isset($attrs['cant_mm']) ? (float) $attrs['cant_mm'] : null;
                $elementData['transition_length'] = isset($attrs['transition_length']) ? (float) $attrs['transition_length'] : null;
            }

            $layers[$layer][] = $elementData;
        }

        // Sort each layer by km_from
        foreach ($layers as $key => $layerElements) {
            usort($layers[$key], fn ($a, $b) => $a['km_from'] <=> $b['km_from']);
        }

        return $layers;
    }

    public function toggleDefects(): void
    {
        $this->showDefects = ! $this->showDefects;
        $this->mapDataCache = $this->getMapData();
    }

    public function toggleHistoricalDefects(): void
    {
        $this->showHistoricalDefects = ! $this->showHistoricalDefects;
        $this->mapDataCache = $this->getMapData();
    }

    protected function getDefectsForMap(): array
    {
        if (! $this->activeLine || (! $this->showDefects && ! $this->showHistoricalDefects)) {
            return [];
        }

        $query = InfDefect::where('line_id', $this->activeLine->id)
            ->with(['element', 'reportedBy']);

        if ($this->showDefects && $this->showHistoricalDefects) {
            // Show all statuses
        } elseif ($this->showDefects) {
            $query->whereIn('status', [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]);
        } else {
            $query->whereIn('status', [InfDefect::STATUS_RESOLVED, InfDefect::STATUS_VERIFIED]);
        }

        // Resolve severity display properties from DB
        $severityFilamentColors = InfDefectSeverityType::pluck('color', 'code')->toArray();
        $severityLabels = InfDefectSeverityType::pluck('label', 'code')->toArray();

        $colorMap = [
            'danger' => '#ef4444',
            'warning' => '#f59e0b',
            'info' => '#3b82f6',
            'success' => '#22c55e',
            'primary' => '#6366f1',
            'gray' => '#6b7280',
        ];

        $defects = [];
        foreach ($query->get() as $defect) {
            // Own coordinates take priority, then fall back to linked element
            $lat = $defect->latitude ? (float) $defect->latitude : null;
            $lng = $defect->longitude ? (float) $defect->longitude : null;

            if (! $lat && $defect->element) {
                $lat = $defect->element->latitude ? (float) $defect->element->latitude : null;
                $lng = $defect->element->longitude ? (float) $defect->element->longitude : null;
            }

            if (! $lat || ! $lng) {
                continue; // Cannot place on map without coordinates
            }

            $filamentColor = $severityFilamentColors[$defect->severity] ?? 'gray';
            $hexColor = $colorMap[$filamentColor] ?? '#6b7280';
            $isHistorical = in_array($defect->status, [InfDefect::STATUS_RESOLVED, InfDefect::STATUS_VERIFIED]);

            $defects[] = [
                'id' => $defect->id,
                'title' => $defect->title,
                'code' => $defect->code,
                'severity' => $defect->severity,
                'severity_label' => $severityLabels[$defect->severity] ?? $defect->severity,
                'severity_color' => $hexColor,
                'status' => $defect->status,
                'is_historical' => $isHistorical,
                'lat' => $lat,
                'lng' => $lng,
                'km_location' => $defect->km_location ? (float) $defect->km_location : null,
                'due_date' => $defect->due_date?->format('d.m.Y'),
                'element_name' => $defect->element?->display_name,
                'reported_by' => $defect->reportedBy?->name,
                'description' => $defect->description,
                'edit_url' => route('filament.admin.resources.inf-defects.edit', $defect->id),
            ];
        }

        return $defects;
    }

    public function getMapData(): array
    {
        $elements = $this->getElements();
        $restrictions = $this->getSpeedRestrictions();

        $mapElements = $elements->map(function ($element) {
            return [
                'id' => $element->id,
                'code' => $element->code,
                'name' => $element->name,
                'type_id' => $element->element_type_id,
                'type_name' => $element->elementType->name ?? $element->elementType->name_de,
                'type_code' => $element->elementType->code,
                'color' => $element->elementType->color ?? '#3b82f6',
                'icon' => $element->elementType->icon,
                'is_point' => $element->is_point_element,
                'km_from' => (float) $element->km_from,
                'km_to' => $element->km_to ? (float) $element->km_to : null,
                'lat' => $element->latitude ? (float) $element->latitude : null,
                'lng' => $element->longitude ? (float) $element->longitude : null,
                'svg' => $element->elementType->symbol_map_svg ?? null,
                'schematic_svg' => $element->elementType->schematic_point_svg ?? null,
                'schematic_start_svg' => $element->elementType->schematic_start_svg ?? null,
                'schematic_middle_svg' => $element->elementType->schematic_middle_svg ?? null,
                'schematic_end_svg' => $element->elementType->schematic_end_svg ?? null,
                'schematic_side' => $element->schematic_side_override,
                'schematic_label_rotated' => (bool) ($element->elementType->schematic_label_rotated ?? false),
                'schematic_facing' => $element->attributeValues
                    ->first(fn ($v) => $v->attribute?->attribute_code === 'direction_validity')
                    ?->value_string,
                'schematic_value' => $element->elementType->schematic_value_attribute
                    ? ($element->attributeValues
                        ->first(fn ($v) => $v->attribute?->attribute_code === $element->elementType->schematic_value_attribute)
                        ?->value_integer
                        ?? $element->attributeValues
                            ->first(fn ($v) => $v->attribute?->attribute_code === $element->elementType->schematic_value_attribute)
                            ?->value_decimal
                        ?? null)
                    : null,
                'attributes' => $element->attributeValues
                    ->filter(fn ($v) => $v->attribute?->show_in_map_popup ?? false)
                    ->mapWithKeys(fn ($v) => [$v->attribute->label => $v->display_value])
                    ->toArray(),
            ];
        })->values()->toArray();

        $mapRestrictions = $restrictions->map(function ($restriction) {
            return [
                'id' => $restriction->id,
                'km_from' => (float) $restriction->km_from,
                'km_to' => (float) $restriction->km_to,
                'speed_kmh' => $restriction->speed_kmh,
                'direction' => $restriction->direction,
                'description' => $restriction->description,
                'type' => $restriction->restriction_type,
            ];
        })->values()->toArray();

        // Calculate bounds for geographic view
        $bounds = null;
        $coordElements = $elements->filter(fn ($e) => $e->latitude && $e->longitude);
        if ($coordElements->isNotEmpty()) {
            $bounds = [
                'south' => $coordElements->min('latitude'),
                'north' => $coordElements->max('latitude'),
                'west' => $coordElements->min('longitude'),
                'east' => $coordElements->max('longitude'),
            ];
        }

        // Calculate km range for schematic view
        $kmRange = null;
        if ($elements->isNotEmpty()) {
            $kmRange = [
                'min' => $elements->min('km_from'),
                'max' => max($elements->max('km_from'), $elements->max('km_to') ?? 0),
            ];
        }

        // Get geometric layers data
        $geometricLayers = $this->mapMode === 'geometric' ? $this->getGeometricLayerData() : null;

        $defects = ($this->mapMode === 'geographic')
            ? $this->getDefectsForMap()
            : [];

        return [
            'elements' => $mapElements,
            'restrictions' => $mapRestrictions,
            'defects' => $defects,
            'showDefects' => $this->showDefects,
            'showHistoricalDefects' => $this->showHistoricalDefects,
            'bounds' => $bounds,
            'kmRange' => $kmRange,
            'geometricLayers' => $geometricLayers,
            'lineInfo' => $this->activeLine ? [
                'id' => $this->activeLine->id,
                'code' => $this->activeLine->code,
                'name' => $this->activeLine->name,
            ] : null,
        ];
    }

    public function toggleMapMode(): void
    {
        // Cycle through: geographic -> schematic -> geometric -> geographic
        $newMode = match ($this->mapMode) {
            'geographic' => 'schematic',
            'schematic' => 'geometric',
            'geometric' => 'geographic',
            default => 'geographic',
        };

        $this->setMapMode($newMode);
    }

    public function setMapMode(string $mode): void
    {
        if (in_array($mode, ['geographic', 'schematic', 'geometric'])) {
            $this->mapMode = $mode;

            // Rebuild element types tree for new map mode
            $this->elementTypesTree = $this->buildElementTypesTree();

            // Reset visible types to all types for new map mode
            $this->visibleTypes = $this->getTypesForCurrentMapMode();

            // Clear enum filters when switching modes
            $this->visibleEnumFilters = [];

            // Reload map data
            $this->mapDataCache = $this->getMapData();
        }
    }

    public function toggleType(int $typeId): void
    {
        if (in_array($typeId, $this->visibleTypes)) {
            $this->visibleTypes = array_values(array_filter($this->visibleTypes, fn ($id) => $id !== $typeId));
        } else {
            $this->visibleTypes[] = $typeId;
        }
        $this->mapDataCache = $this->getMapData();
    }

    public function toggleTypeWithChildren(int $typeId, bool $enable): void
    {
        $type = InfElementType::with('descendants')->find($typeId);
        if (! $type) {
            return;
        }

        $ids = $type->getDescendantIds();

        if ($enable) {
            $this->visibleTypes = array_values(array_unique(array_merge($this->visibleTypes, $ids)));
        } else {
            $this->visibleTypes = array_values(array_filter($this->visibleTypes, fn ($id) => ! in_array($id, $ids)));
        }

        $this->mapDataCache = $this->getMapData();
    }

    public function showAllTypes(): void
    {
        $this->visibleTypes = $this->getTypesForCurrentMapMode();
        $this->visibleEnumFilters = []; // Clear enum filters when showing all
        $this->mapDataCache = $this->getMapData();
    }

    public function hideAllTypes(): void
    {
        $this->visibleTypes = [];
        $this->visibleEnumFilters = [];
        $this->mapDataCache = $this->getMapData();
    }

    public function toggleEnumFilter(int $typeId, string $attrCode, string $value): void
    {
        $key = "{$typeId}_{$attrCode}_{$value}";

        if (isset($this->visibleEnumFilters[$key]) && $this->visibleEnumFilters[$key]) {
            unset($this->visibleEnumFilters[$key]);
        } else {
            $this->visibleEnumFilters[$key] = true;
        }

        $this->mapDataCache = $this->getMapData();
    }

    public function toggleEnumGroup(int $typeId, string $attrCode, bool $enable): void
    {
        // Get all enum options for this attribute
        $attr = InfElementTypeAttribute::where('element_type_id', $typeId)
            ->where('attribute_code', $attrCode)
            ->first();

        if (! $attr || ! $attr->enum_options) {
            return;
        }

        foreach ($attr->enum_options as $opt) {
            $key = "{$typeId}_{$attrCode}_{$opt['value']}";
            if ($enable) {
                $this->visibleEnumFilters[$key] = true;
            } else {
                unset($this->visibleEnumFilters[$key]);
            }
        }

        $this->mapDataCache = $this->getMapData();
    }

    public function isEnumFilterActive(int $typeId, string $attrCode, string $value): bool
    {
        $key = "{$typeId}_{$attrCode}_{$value}";

        return $this->visibleEnumFilters[$key] ?? false;
    }

    public function selectElement(int $elementId): void
    {
        $element = InfElement::with(['elementType', 'attributeValues.attribute', 'parent', 'children'])
            ->find($elementId);

        if ($element) {
            $this->selectedElement = [
                'id' => $element->id,
                'code' => $element->code,
                'name' => $element->name,
                'type' => $element->elementType->name ?? $element->elementType->name_de,
                'type_color' => $element->elementType->color,
                'km_position' => $element->km_position,
                'coordinates' => $element->has_coordinates
                    ? number_format($element->latitude, 6).', '.number_format($element->longitude, 6)
                    : null,
                'state' => $element->state,
                'parent' => $element->parent ? [
                    'id' => $element->parent->id,
                    'name' => $element->parent->name ?? $element->parent->code,
                ] : null,
                'children_count' => $element->children->count(),
                'attributes' => $element->attributeValues
                    ->mapWithKeys(fn ($v) => [$v->attribute->label => $v->display_value])
                    ->toArray(),
                'edit_url' => route('filament.admin.resources.inf-elements.edit', $element->id),
            ];
        }
    }

    public function closeElementDetails(): void
    {
        $this->selectedElement = null;
    }
}
