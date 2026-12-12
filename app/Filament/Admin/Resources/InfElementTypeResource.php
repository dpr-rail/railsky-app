<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfElementTypeResource\Pages;
use App\Filament\Admin\Resources\InfElementTypeResource\RelationManagers\TypeAttributesRelationManager;
use App\Filament\Concerns\HasModuleAccess;
use App\Forms\Components\SvgEditor;
use App\Models\InfElement;
use App\Models\InfElementType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfElementTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = InfElementType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.element_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.element_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.element_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.infrastructure.sections.element_type_details'))
                    ->schema([
                        Forms\Components\Select::make('parent_id')
                            ->label(t('railsky.infrastructure.labels.parent_type'))
                            ->relationship('parent', 'name_de')
                            ->searchable()
                            ->preload()
                            ->helperText(t('railsky.infrastructure.help.parent_type_hierarchy')),

                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100)
                            ->alphaDash()
                            ->placeholder('main_signal'),

                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_de'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_en')
                            ->label(t('railsky.labels.name_en'))
                            ->maxLength(255),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.display_settings'))
                    ->schema([
                        Forms\Components\TextInput::make('icon')
                            ->label(t('railsky.labels.icon'))
                            ->placeholder('heroicon-o-signal')
                            ->maxLength(100)
                            ->helperText(t('railsky.infrastructure.help.heroicon_name')),

                        Forms\Components\ColorPicker::make('color')
                            ->label(t('railsky.labels.color'))
                            ->helperText(t('railsky.infrastructure.help.map_marker_color')),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(t('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.technical_settings'))
                    ->schema([
                        Forms\Components\TextInput::make('railml_type')
                            ->label(t('railsky.infrastructure.labels.railml_type'))
                            ->maxLength(100)
                            ->helperText(t('railsky.infrastructure.help.railml_mapping')),

                        Forms\Components\Toggle::make('is_point_element')
                            ->label(t('railsky.infrastructure.labels.is_point_element'))
                            ->default(true)
                            ->helperText(t('railsky.infrastructure.help.point_vs_linear')),

                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.labels.is_active'))
                            ->default(true),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.service_facility'))
                    ->schema([
                        Forms\Components\Toggle::make('is_service_facility')
                            ->label(t('railsky.infrastructure.labels.is_service_facility'))
                            ->helperText(t('railsky.infrastructure.help.is_service_facility_type'))
                            ->live()
                            ->default(false),

                        Forms\Components\Select::make('service_kind')
                            ->label(t('railsky.infrastructure.labels.service_kind'))
                            ->options(fn () => collect(InfElement::SERVICE_KINDS)->mapWithKeys(fn (string $k) => [$k => __('railsky.infrastructure.options.service_kind.'.$k)])->all())
                            ->visible(fn (Get $get): bool => (bool) $get('is_service_facility')),
                    ])->columns(2)
                    ->collapsible(),

                Section::make(__('railsky.infrastructure.sections.visibility_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('show_in_vzg')
                            ->label(t('railsky.infrastructure.labels.show_in_vzg'))
                            ->helperText(t('railsky.infrastructure.help.show_in_vzg')),

                        Forms\Components\Toggle::make('show_in_timetable')
                            ->label(t('railsky.infrastructure.labels.show_in_timetable'))
                            ->helperText(t('railsky.infrastructure.help.show_in_timetable')),

                        Forms\Components\Toggle::make('show_code')
                            ->label(t('railsky.infrastructure.labels.show_code'))
                            ->default(true)
                            ->helperText(t('railsky.infrastructure.help.show_code')),

                        Forms\Components\Toggle::make('show_name')
                            ->label(t('railsky.infrastructure.labels.show_name'))
                            ->default(true)
                            ->helperText(t('railsky.infrastructure.help.show_name')),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.map_visibility'))
                    ->description(t('railsky.infrastructure.help.map_visibility_description'))
                    ->schema([
                        Forms\Components\Toggle::make('show_on_geographic')
                            ->label(t('railsky.infrastructure.labels.show_on_geographic'))
                            ->helperText(t('railsky.infrastructure.help.show_on_geographic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_schematic')
                            ->label(t('railsky.infrastructure.labels.show_on_schematic'))
                            ->helperText(t('railsky.infrastructure.help.show_on_schematic'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_on_geometric')
                            ->label(t('railsky.infrastructure.labels.show_on_geometric'))
                            ->helperText(t('railsky.infrastructure.help.show_on_geometric'))
                            ->default(false)
                            ->live(),

                        Forms\Components\Select::make('geometric_layer')
                            ->label(t('railsky.infrastructure.labels.geometric_layer'))
                            ->options([
                                'gradient' => __('railsky.infrastructure.options.geometric_layer.gradient'),
                                'curvature' => __('railsky.infrastructure.options.geometric_layer.curvature'),
                                'cant' => __('railsky.infrastructure.options.geometric_layer.cant'),
                            ])
                            ->helperText(t('railsky.infrastructure.help.geometric_layer'))
                            ->visible(fn ($get): bool => $get('show_on_geometric')),
                    ])->columns(4),

                Section::make(__('railsky.infrastructure.sections.schematic_settings'))
                    ->schema([
                        Forms\Components\Select::make('schematic_type')
                            ->label(t('railsky.infrastructure.labels.schematic_type'))
                            ->options([
                                'point' => __('railsky.infrastructure.options.schematic_type.point'),
                                'linear' => __('railsky.infrastructure.options.schematic_type.linear'),
                                'area' => __('railsky.infrastructure.options.schematic_type.area'),
                            ])
                            ->default('point')
                            ->live()
                            ->helperText(t('railsky.infrastructure.help.schematic_type')),

                        Forms\Components\Select::make('schematic_default_side')
                            ->label(t('railsky.infrastructure.labels.schematic_default_side'))
                            ->options([
                                'left' => __('railsky.infrastructure.options.side.left'),
                                'right' => __('railsky.infrastructure.options.side.right'),
                                'center' => __('railsky.infrastructure.options.side.center'),
                            ])
                            ->default('right'),

                        Forms\Components\TextInput::make('schematic_scale_factor')
                            ->label(t('railsky.infrastructure.labels.schematic_scale_factor'))
                            ->numeric()
                            ->step(0.1)
                            ->default(1.0)
                            ->suffix('x'),

                        Forms\Components\TextInput::make('schematic_base_width_mm')
                            ->label(t('railsky.infrastructure.labels.schematic_base_width'))
                            ->numeric()
                            ->step(0.1)
                            ->suffix('mm'),

                        Forms\Components\TextInput::make('schematic_base_height_mm')
                            ->label(t('railsky.infrastructure.labels.schematic_base_height'))
                            ->numeric()
                            ->step(0.1)
                            ->suffix('mm'),

                        Forms\Components\Select::make('schematic_value_attribute')
                            ->label(t('railsky.infrastructure.labels.schematic_value_attribute'))
                            ->options(fn (?InfElementType $record) => $record
                                ? $record->getAllAttributes()->pluck('label', 'code')->toArray()
                                : []
                            )
                            ->searchable()
                            ->helperText(t('railsky.infrastructure.help.schematic_value_attribute')),

                        Forms\Components\Select::make('schematic_value_position')
                            ->label(t('railsky.infrastructure.labels.schematic_value_position'))
                            ->options([
                                'above' => __('railsky.infrastructure.options.position.above'),
                                'below' => __('railsky.infrastructure.options.position.below'),
                                'left' => __('railsky.infrastructure.options.position.left'),
                                'right' => __('railsky.infrastructure.options.position.right'),
                                'inside' => __('railsky.infrastructure.options.position.inside'),
                            ]),
                    ])->columns(3)
                    ->collapsible(),

                Section::make(__('railsky.infrastructure.sections.svg_symbols'))
                    ->schema([
                        SvgEditor::make('symbol_map_svg')
                            ->label(t('railsky.infrastructure.labels.symbol_map_svg'))
                            ->helperText(t('railsky.infrastructure.help.svg_code_or_upload'))
                            ->availableAttributes(fn (?InfElementType $record): array => $record
                                ? $record->getAllAttributes()->pluck('label', 'code')->toArray()
                                : []
                            )
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Section::make(__('railsky.infrastructure.sections.system_info'))
                    ->schema([
                        Forms\Components\Placeholder::make('is_system_type_info')
                            ->label(t('railsky.infrastructure.labels.system_type'))
                            ->content(fn (?InfElementType $record): string => $record?->is_system_type
                                ? __('railsky.infrastructure.info.system_type_yes')
                                : __('railsky.infrastructure.info.system_type_no')
                            ),
                    ])
                    ->visible(fn (?InfElementType $record): bool => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name_de')
                    ->label(t('railsky.labels.name_de'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('parent.name_de')
                    ->label(t('railsky.infrastructure.labels.parent_type'))
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('icon')
                    ->label(t('railsky.labels.icon'))
                    ->toggleable(),

                Tables\Columns\ColorColumn::make('color')
                    ->label(t('railsky.labels.color'))
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_point_element')
                    ->label(t('railsky.infrastructure.labels.point'))
                    ->boolean()
                    ->trueIcon('heroicon-o-map-pin')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_system_type')
                    ->label(t('railsky.infrastructure.labels.system'))
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('elements_count')
                    ->label(t('railsky.infrastructure.labels.elements'))
                    ->counts('elements')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.labels.active'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('show_in_vzg')
                    ->label(t('railsky.infrastructure.labels.vzg'))
                    ->boolean()
                    ->trueIcon('heroicon-o-document-chart-bar')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('show_in_timetable')
                    ->label(t('railsky.infrastructure.labels.timetable'))
                    ->boolean()
                    ->trueIcon('heroicon-o-clock')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('show_code')
                    ->label(t('railsky.infrastructure.labels.show_code'))
                    ->boolean()
                    ->trueIcon('heroicon-o-hashtag')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('show_name')
                    ->label(t('railsky.infrastructure.labels.show_name'))
                    ->boolean()
                    ->trueIcon('heroicon-o-tag')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('show_on_geographic')
                    ->label(t('railsky.infrastructure.labels.geo'))
                    ->boolean()
                    ->trueIcon('heroicon-o-globe-alt')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('show_on_schematic')
                    ->label(t('railsky.infrastructure.labels.schematic_short'))
                    ->boolean()
                    ->trueIcon('heroicon-o-bars-3')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('show_on_geometric')
                    ->label(t('railsky.infrastructure.labels.geometric_short'))
                    ->boolean()
                    ->trueIcon('heroicon-o-chart-bar')
                    ->falseIcon('heroicon-o-minus')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('geometric_layer')
                    ->label(t('railsky.infrastructure.labels.layer'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'gradient' => 'success',
                        'curvature' => 'warning',
                        'cant' => 'info',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                Tables\Filters\SelectFilter::make('parent_id')
                    ->label(t('railsky.infrastructure.labels.parent_type'))
                    ->relationship('parent', 'name_de')
                    ->searchable()
                    ->preload(),

                Tables\Filters\TernaryFilter::make('is_point_element')
                    ->label(t('railsky.infrastructure.labels.point_element')),

                Tables\Filters\TernaryFilter::make('is_system_type')
                    ->label(t('railsky.infrastructure.labels.system_type')),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(t('railsky.labels.active')),

                Tables\Filters\TernaryFilter::make('show_in_vzg')
                    ->label(t('railsky.infrastructure.labels.show_in_vzg')),

                Tables\Filters\TernaryFilter::make('show_in_timetable')
                    ->label(t('railsky.infrastructure.labels.show_in_timetable')),

                Tables\Filters\TernaryFilter::make('show_on_geographic')
                    ->label(t('railsky.infrastructure.labels.show_on_geographic')),

                Tables\Filters\TernaryFilter::make('show_on_schematic')
                    ->label(t('railsky.infrastructure.labels.show_on_schematic')),

                Tables\Filters\TernaryFilter::make('show_on_geometric')
                    ->label(t('railsky.infrastructure.labels.show_on_geometric')),

                Tables\Filters\SelectFilter::make('geometric_layer')
                    ->label(t('railsky.infrastructure.labels.geometric_layer'))
                    ->options([
                        'gradient' => __('railsky.infrastructure.options.geometric_layer.gradient'),
                        'curvature' => __('railsky.infrastructure.options.geometric_layer.curvature'),
                        'cant' => __('railsky.infrastructure.options.geometric_layer.cant'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->visible(fn (InfElementType $record): bool => $record->can_delete),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            TypeAttributesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfElementTypes::route('/'),
            'create' => Pages\CreateInfElementType::route('/create'),
            'view' => Pages\ViewInfElementType::route('/{record}'),
            'edit' => Pages\EditInfElementType::route('/{record}/edit'),
        ];
    }
}
