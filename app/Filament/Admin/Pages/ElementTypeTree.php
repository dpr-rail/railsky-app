<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElementType;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class ElementTypeTree extends Page implements HasForms
{
    use HasModuleAccess, InteractsWithForms;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.admin.pages.element-type-tree';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'element-type-tree';

    public ?int $editingTypeId = null;

    public ?array $formData = [];

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.element_types.tree_view');
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.element_types.tree_view');
    }

    public function getSubheading(): ?string
    {
        return __('railsky.infrastructure.element_types.tree_view_description');
    }

    public function editType(int $typeId): void
    {
        $this->editingTypeId = $typeId;
        $type = InfElementType::find($typeId);

        if ($type) {
            $this->formData = $type->toArray();
            $this->mountAction('editTypeAction');
        }
    }

    public function editTypeAction(): Action
    {
        return Action::make('editTypeAction')
            ->label(__('railsky.infrastructure.element_types.edit_type'))
            ->slideOver()
            ->form([
                Section::make(__('railsky.infrastructure.sections.element_type_details'))
                    ->schema([
                        Forms\Components\Select::make('parent_id')
                            ->label(__('railsky.infrastructure.labels.parent_type'))
                            ->options(fn () => InfElementType::where('id', '!=', $this->editingTypeId)->pluck('name_de', 'id'))
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100),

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
                            ->maxLength(100),

                        Forms\Components\ColorPicker::make('color')
                            ->label(__('railsky.labels.color')),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.technical_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_point_element')
                            ->label(__('railsky.infrastructure.labels.is_point_element'))
                            ->default(true),

                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.is_active'))
                            ->default(true),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.map_visibility'))
                    ->schema([
                        Forms\Components\Toggle::make('show_on_geographic')
                            ->label(__('railsky.infrastructure.labels.show_on_geographic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_schematic')
                            ->label(__('railsky.infrastructure.labels.show_on_schematic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_geometric')
                            ->label(__('railsky.infrastructure.labels.show_on_geometric'))
                            ->default(false)
                            ->live(),

                        Forms\Components\Select::make('geometric_layer')
                            ->label(__('railsky.infrastructure.labels.geometric_layer'))
                            ->options([
                                'gradient' => __('railsky.infrastructure.options.geometric_layer.gradient'),
                                'curvature' => __('railsky.infrastructure.options.geometric_layer.curvature'),
                                'cant' => __('railsky.infrastructure.options.geometric_layer.cant'),
                            ])
                            ->visible(fn (Get $get): bool => $get('show_on_geometric')),
                    ])->columns(4)
                    ->collapsible(),
            ])
            ->fillForm(fn () => $this->formData)
            ->action(function (array $data): void {
                $type = InfElementType::find($this->editingTypeId);

                if ($type) {
                    $type->update($data);

                    Notification::make()
                        ->title(__('railsky.notifications.saved'))
                        ->success()
                        ->send();

                    $this->dispatch('tree-updated');
                }
            });
    }

    public function createTypeAction(): Action
    {
        return Action::make('createTypeAction')
            ->label(__('railsky.infrastructure.element_types.create_new'))
            ->icon('heroicon-o-plus')
            ->slideOver()
            ->form([
                Section::make(__('railsky.infrastructure.sections.element_type_details'))
                    ->schema([
                        Forms\Components\Select::make('parent_id')
                            ->label(__('railsky.infrastructure.labels.parent_type'))
                            ->options(fn () => InfElementType::pluck('name_de', 'id'))
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(InfElementType::class, 'code')
                            ->maxLength(100)
                            ->alphaDash(),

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
                            ->maxLength(100),

                        Forms\Components\ColorPicker::make('color')
                            ->label(__('railsky.labels.color')),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.technical_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_point_element')
                            ->label(__('railsky.infrastructure.labels.is_point_element'))
                            ->default(true),

                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.is_active'))
                            ->default(true),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.map_visibility'))
                    ->schema([
                        Forms\Components\Toggle::make('show_on_geographic')
                            ->label(__('railsky.infrastructure.labels.show_on_geographic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_schematic')
                            ->label(__('railsky.infrastructure.labels.show_on_schematic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_geometric')
                            ->label(__('railsky.infrastructure.labels.show_on_geometric'))
                            ->default(false)
                            ->live(),

                        Forms\Components\Select::make('geometric_layer')
                            ->label(__('railsky.infrastructure.labels.geometric_layer'))
                            ->options([
                                'gradient' => __('railsky.infrastructure.options.geometric_layer.gradient'),
                                'curvature' => __('railsky.infrastructure.options.geometric_layer.curvature'),
                                'cant' => __('railsky.infrastructure.options.geometric_layer.cant'),
                            ])
                            ->visible(fn (Get $get): bool => $get('show_on_geometric')),
                    ])->columns(4)
                    ->collapsible(),
            ])
            ->action(function (array $data): void {
                InfElementType::create($data);

                Notification::make()
                    ->title(__('railsky.notifications.created'))
                    ->success()
                    ->send();

                $this->dispatch('tree-updated');
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->createTypeAction(),
            Action::make('backToList')
                ->label(__('railsky.infrastructure.element_types.back_to_list'))
                ->icon('heroicon-o-table-cells')
                ->url(fn () => route('filament.admin.resources.inf-element-types.index'))
                ->color('gray'),
        ];
    }

    public static function getElementTypeTreeData(): array
    {
        $rootTypes = InfElementType::roots()
            ->with(['children.children.children.children', 'typeAttributes', 'children.typeAttributes', 'children.children.typeAttributes', 'children.children.children.typeAttributes'])
            ->orderBy('sort_order')
            ->get();

        return self::buildTreeData($rootTypes);
    }

    protected static function buildTreeData($types): array
    {
        $result = [];

        foreach ($types as $type) {
            $node = [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name_de ?? $type->code,
                'icon' => $type->icon,
                'color' => $type->color ?? '#6b7280',
                'is_point_element' => $type->is_point_element,
                'is_system_type' => $type->is_system_type,
                'is_active' => $type->is_active,
                'attributes' => $type->typeAttributes->map(fn ($attr) => [
                    'code' => $attr->attribute_code,
                    'label' => $attr->label_de ?? $attr->attribute_code,
                    'data_type' => $attr->data_type,
                    'is_required' => $attr->is_required,
                ])->toArray(),
                'children' => $type->children->isNotEmpty()
                    ? self::buildTreeData($type->children)
                    : [],
            ];

            $result[] = $node;
        }

        return $result;
    }
}
