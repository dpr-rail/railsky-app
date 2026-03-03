<?php

namespace App\Filament\Admin\Resources\InfElementTypeResource\Pages;

use App\Filament\Admin\Resources\InfElementTypeResource;
use App\Models\InfElementType;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

class ManageInfElementTypes extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = InfElementTypeResource::class;

    protected string $view = 'filament.admin.resources.inf-element-type-resource.pages.manage-inf-element-types';

    public ?int $selectedTypeId = null;

    public ?array $formData = [];

    public array $treeData = [];

    public bool $isCreating = false;

    public ?int $createUnderParentId = null;

    public function mount(): void
    {
        $this->loadTreeData();
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.resources.element_type.plural_label');
    }

    public function getHeading(): string
    {
        return __('railsky.infrastructure.resources.element_type.plural_label');
    }

    protected function loadTreeData(): void
    {
        // Load all types at once to avoid N+1 queries
        $allTypes = InfElementType::with('typeAttributes')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('id');

        // Build tree from flat list
        $this->treeData = $this->buildTreeFromFlat($allTypes);
    }

    protected function buildTreeFromFlat(Collection $allTypes): array
    {
        $tree = [];
        $lookup = [];

        // First pass: create lookup and basic node structure
        foreach ($allTypes as $type) {
            $lookup[$type->id] = [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name_de ?? $type->code,
                'color' => $type->color ?? '#6b7280',
                'is_active' => $type->is_active,
                'is_system_type' => $type->is_system_type,
                'is_point_element' => $type->is_point_element,
                'has_children' => false,
                'attributes_count' => $type->typeAttributes->count(),
                'children' => [],
                'parent_id' => $type->parent_id,
            ];
        }

        // Second pass: build hierarchy
        foreach ($lookup as $id => &$node) {
            if ($node['parent_id'] && isset($lookup[$node['parent_id']])) {
                $lookup[$node['parent_id']]['children'][] = &$node;
                $lookup[$node['parent_id']]['has_children'] = true;
            } else {
                $tree[] = &$node;
            }
        }

        // Clean up parent_id from output
        $cleanTree = function (&$nodes) use (&$cleanTree) {
            foreach ($nodes as &$node) {
                unset($node['parent_id']);
                if (! empty($node['children'])) {
                    $cleanTree($node['children']);
                }
            }
        };
        $cleanTree($tree);

        return $tree;
    }

    public function selectType(int $typeId): void
    {
        $this->isCreating = false;
        $this->createUnderParentId = null;
        $this->selectedTypeId = $typeId;

        $type = InfElementType::find($typeId);
        if ($type) {
            $this->formData = $type->toArray();
            $this->form->fill($this->formData);
        }
    }

    public function startCreate(?int $parentId = null): void
    {
        $this->isCreating = true;
        $this->createUnderParentId = $parentId;
        $this->selectedTypeId = null;

        $this->formData = [
            'parent_id' => $parentId,
            'is_active' => true,
            'is_point_element' => true,
            'show_on_geographic' => true,
            'show_on_schematic' => true,
            'show_on_geometric' => false,
            'schematic_type' => 'point',
            'schematic_default_side' => 'right',
            'schematic_scale_factor' => 1.0,
            'sort_order' => 0,
        ];

        $this->form->fill($this->formData);
    }

    public function cancelEdit(): void
    {
        $this->selectedTypeId = null;
        $this->isCreating = false;
        $this->createUnderParentId = null;
        $this->formData = [];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if ($this->isCreating) {
            $type = InfElementType::create($data);

            Notification::make()
                ->title(__('railsky.notifications.created'))
                ->success()
                ->send();

            $this->loadTreeData();
            $this->selectType($type->id);
        } else {
            $type = InfElementType::find($this->selectedTypeId);

            if ($type) {
                $type->update($data);

                Notification::make()
                    ->title(__('railsky.notifications.saved'))
                    ->success()
                    ->send();

                $this->loadTreeData();
                $this->formData = $type->fresh()->toArray();
            }
        }
    }

    public function deleteType(): void
    {
        if (! $this->selectedTypeId) {
            return;
        }

        $type = InfElementType::find($this->selectedTypeId);

        if (! $type) {
            return;
        }

        if ($type->is_system_type) {
            Notification::make()
                ->title(__('railsky.infrastructure.errors.cannot_delete_system_type'))
                ->danger()
                ->send();

            return;
        }

        if ($type->elements()->exists()) {
            Notification::make()
                ->title(__('railsky.infrastructure.errors.cannot_delete_type_with_elements'))
                ->danger()
                ->send();

            return;
        }

        // Move children to parent
        $type->children()->update(['parent_id' => $type->parent_id]);

        $type->delete();

        Notification::make()
            ->title(__('railsky.notifications.deleted'))
            ->success()
            ->send();

        $this->selectedTypeId = null;
        $this->formData = [];
        $this->loadTreeData();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.infrastructure.sections.element_type_details'))
                    ->schema([
                        Forms\Components\Select::make('parent_id')
                            ->label(__('railsky.infrastructure.labels.parent_type'))
                            ->options(function () {
                                $query = InfElementType::query();

                                if ($this->selectedTypeId) {
                                    $query->where('id', '!=', $this->selectedTypeId);
                                }

                                return $query->pluck('name_de', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->helperText(__('railsky.infrastructure.help.parent_type_hierarchy')),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100)
                            ->alphaDash()
                            ->placeholder('main_signal'),

                        Forms\Components\TextInput::make('name_de')
                            ->label(__('railsky.labels.name_de'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_en')
                            ->label(__('railsky.labels.name_en'))
                            ->maxLength(255),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.display_settings'))
                    ->schema([
                        Forms\Components\TextInput::make('icon')
                            ->label(__('railsky.labels.icon'))
                            ->placeholder('heroicon-o-signal')
                            ->maxLength(100)
                            ->helperText(__('railsky.infrastructure.help.heroicon_name')),

                        Forms\Components\ColorPicker::make('color')
                            ->label(__('railsky.labels.color'))
                            ->helperText(__('railsky.infrastructure.help.map_marker_color')),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.technical_settings'))
                    ->schema([
                        Forms\Components\TextInput::make('railml_type')
                            ->label(__('railsky.infrastructure.labels.railml_type'))
                            ->maxLength(100)
                            ->helperText(__('railsky.infrastructure.help.railml_mapping')),

                        Forms\Components\Toggle::make('is_point_element')
                            ->label(__('railsky.infrastructure.labels.is_point_element'))
                            ->default(true)
                            ->helperText(__('railsky.infrastructure.help.point_vs_linear')),

                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.is_active'))
                            ->default(true),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.visibility_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('show_in_vzg')
                            ->label(__('railsky.infrastructure.labels.show_in_vzg'))
                            ->helperText(__('railsky.infrastructure.help.show_in_vzg')),

                        Forms\Components\Toggle::make('show_in_timetable')
                            ->label(__('railsky.infrastructure.labels.show_in_timetable'))
                            ->helperText(__('railsky.infrastructure.help.show_in_timetable')),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.map_visibility'))
                    ->description(__('railsky.infrastructure.help.map_visibility_description'))
                    ->schema([
                        Forms\Components\Toggle::make('show_on_geographic')
                            ->label(__('railsky.infrastructure.labels.show_on_geographic'))
                            ->helperText(__('railsky.infrastructure.help.show_on_geographic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_schematic')
                            ->label(__('railsky.infrastructure.labels.show_on_schematic'))
                            ->helperText(__('railsky.infrastructure.help.show_on_schematic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_geometric')
                            ->label(__('railsky.infrastructure.labels.show_on_geometric'))
                            ->helperText(__('railsky.infrastructure.help.show_on_geometric'))
                            ->default(false)
                            ->live(),

                        Forms\Components\Select::make('geometric_layer')
                            ->label(__('railsky.infrastructure.labels.geometric_layer'))
                            ->options([
                                'gradient' => __('railsky.infrastructure.options.geometric_layer.gradient'),
                                'curvature' => __('railsky.infrastructure.options.geometric_layer.curvature'),
                                'cant' => __('railsky.infrastructure.options.geometric_layer.cant'),
                            ])
                            ->helperText(__('railsky.infrastructure.help.geometric_layer'))
                            ->visible(fn (Get $get): bool => $get('show_on_geometric')),
                    ])->columns(4)
                    ->collapsible(),

                Section::make(__('railsky.infrastructure.sections.schematic_settings'))
                    ->schema([
                        Forms\Components\Select::make('schematic_type')
                            ->label(__('railsky.infrastructure.labels.schematic_type'))
                            ->options([
                                'point' => __('railsky.infrastructure.options.schematic_type.point'),
                                'linear' => __('railsky.infrastructure.options.schematic_type.linear'),
                                'area' => __('railsky.infrastructure.options.schematic_type.area'),
                            ])
                            ->default('point')
                            ->live()
                            ->helperText(__('railsky.infrastructure.help.schematic_type')),

                        Forms\Components\Select::make('schematic_default_side')
                            ->label(__('railsky.infrastructure.labels.schematic_default_side'))
                            ->options([
                                'left' => __('railsky.infrastructure.options.side.left'),
                                'right' => __('railsky.infrastructure.options.side.right'),
                                'center' => __('railsky.infrastructure.options.side.center'),
                            ])
                            ->default('right'),

                        Forms\Components\TextInput::make('schematic_scale_factor')
                            ->label(__('railsky.infrastructure.labels.schematic_scale_factor'))
                            ->numeric()
                            ->step(0.1)
                            ->default(1.0)
                            ->suffix('x'),

                        Forms\Components\TextInput::make('schematic_base_width_mm')
                            ->label(__('railsky.infrastructure.labels.schematic_base_width'))
                            ->numeric()
                            ->step(0.1)
                            ->suffix('mm'),

                        Forms\Components\TextInput::make('schematic_base_height_mm')
                            ->label(__('railsky.infrastructure.labels.schematic_base_height'))
                            ->numeric()
                            ->step(0.1)
                            ->suffix('mm'),
                    ])->columns(3)
                    ->collapsible()
                    ->collapsed(),
            ])
            ->statePath('formData');
    }
}
