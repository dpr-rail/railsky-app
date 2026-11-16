<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfElementResource\Pages;
use App\Filament\Admin\Resources\InfElementResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class InfElementResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfElement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 3;

    /**
     * Filter elements by active line from session.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->where('line_id', $activeLine->id);
        } else {
            // If no line selected, show only elements from accessible lines
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereIn('line_id', $accessibleLineIds);
        }

        return $query;
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.element.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.element.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.element.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Hidden line_id - automatically set from session
                Forms\Components\Hidden::make('line_id')
                    ->default(fn () => app(InfLineAccessService::class)->getActiveLine()?->id),

                Section::make(__('railsky.infrastructure.sections.element_details'))
                    ->schema([
                        Forms\Components\ViewField::make('element_type_id')
                            ->label(t('railsky.infrastructure.labels.element_type'))
                            ->view('filament.forms.components.element-type-tree-radio')
                            ->viewData(fn () => ['elementTypesTree' => static::buildElementTypeTree()])
                            ->required()
                            ->live(debounce: 300)
                            ->afterStateUpdated(function (callable $set, $state) {
                                // Reset element_attributes when type changes
                                $set('element_attributes', []);
                            })
                            ->columnSpanFull(),

                        Forms\Components\Select::make('parent_id')
                            ->label(t('railsky.infrastructure.labels.parent_element'))
                            ->options(fn (Get $get) => InfElement::where('line_id', app(InfLineAccessService::class)->getActiveLine()?->id)
                                ->with('elementType')
                                ->orderBy('km_from')
                                ->get()
                                ->mapWithKeys(fn (InfElement $el) => [$el->id => static::formatParentElementLabel($el)])
                            )
                            ->searchable()
                            ->preload()
                            ->helperText(t('railsky.infrastructure.help.parent_element')),

                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->maxLength(100)
                            ->placeholder('W1'),

                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name'))
                            ->maxLength(255)
                            ->placeholder('Weiche 1'),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.position'))
                    ->schema([
                        Forms\Components\TextInput::make('km_from')
                            ->label(t('railsky.infrastructure.labels.km_from'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->required(),

                        Forms\Components\TextInput::make('km_to')
                            ->label(t('railsky.infrastructure.labels.km_to'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->helperText(t('railsky.infrastructure.help.km_to_for_linear'))
                            ->visible(function (Get $get): bool {
                                $elementTypeId = $get('element_type_id');
                                if (! $elementTypeId) {
                                    return false;
                                }
                                $elementType = InfElementType::find($elementTypeId);

                                return $elementType && ! $elementType->is_point_element;
                            }),

                        Forms\Components\TextInput::make('latitude')
                            ->label(t('railsky.infrastructure.labels.latitude'))
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-90)
                            ->maxValue(90),

                        Forms\Components\TextInput::make('longitude')
                            ->label(t('railsky.infrastructure.labels.longitude'))
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-180)
                            ->maxValue(180),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.status_validity'))
                    ->schema([
                        Forms\Components\Select::make('state')
                            ->label(t('railsky.infrastructure.labels.state'))
                            ->options([
                                InfElement::STATE_OPERATIONAL => __('railsky.infrastructure.options.state.operational'),
                                InfElement::STATE_PLANNED => __('railsky.infrastructure.options.state.planned'),
                                InfElement::STATE_CLOSED => __('railsky.infrastructure.options.state.closed'),
                                InfElement::STATE_DISMANTLED => __('railsky.infrastructure.options.state.dismantled'),
                            ])
                            ->default(InfElement::STATE_OPERATIONAL)
                            ->required(),

                        Forms\Components\DatePicker::make('valid_from')
                            ->label(t('railsky.labels.valid_from'))
                            ->default(now()),

                        Forms\Components\DatePicker::make('valid_to')
                            ->label(t('railsky.labels.valid_to')),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.external_reference'))
                    ->schema([
                        Forms\Components\Toggle::make('is_external_reference')
                            ->label(t('railsky.infrastructure.labels.is_external_reference'))
                            ->helperText(t('railsky.infrastructure.help.is_external_reference'))
                            ->live()
                            ->default(false),

                        Forms\Components\TextInput::make('external_owner_name')
                            ->label(t('railsky.infrastructure.labels.external_owner_name'))
                            ->placeholder(__('railsky.infrastructure.placeholders.external_owner_name'))
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('is_external_reference')),
                    ])->columns(2)
                    ->collapsible(),

                Section::make(__('railsky.infrastructure.sections.service_facility'))
                    ->schema([
                        Forms\Components\Select::make('is_service_facility')
                            ->label(t('railsky.infrastructure.labels.is_service_facility'))
                            ->helperText(t('railsky.infrastructure.help.is_service_facility_element'))
                            ->options([
                                1 => __('railsky.common.yes'),
                                0 => __('railsky.common.no'),
                            ])
                            ->placeholder('—')
                            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (bool) $state)
                            ->live(),

                        Forms\Components\Select::make('service_kind')
                            ->label(t('railsky.infrastructure.labels.service_kind'))
                            ->options(fn () => collect(\App\Models\InfElement::SERVICE_KINDS)->mapWithKeys(fn (string $k) => [$k => __('railsky.infrastructure.options.service_kind.'.$k)])->all())
                            ->placeholder('—'),
                    ])->columns(2)
                    ->collapsible(),

                Section::make(__('railsky.labels.notes'))
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label(t('railsky.labels.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->collapsible(),

                // Dynamic attributes section based on selected element type
                // Key ensures full re-render when element_type_id changes
                Section::make(__('railsky.infrastructure.sections.type_attributes'))
                    ->schema(fn (Get $get): array => static::getAttributeFields($get('element_type_id')))
                    ->visible(fn (Get $get): bool => filled($get('element_type_id')))
                    ->columns(2)
                    ->collapsible()
                    ->key(fn (Get $get): string => 'type_attributes_'.($get('element_type_id') ?? 'none')),
            ]);
    }

    /**
     * Format the option label for the parent element select: start-km, element
     * type, and (if present) the element name.
     */
    protected static function formatParentElementLabel(InfElement $el): string
    {
        $label = implode(' – ', array_filter([$el->km_position, $el->elementType?->name]));

        if (filled($el->name)) {
            $label .= ' – '.$el->name;
        }

        return $label;
    }

    /**
     * Build the hierarchical tree of active element types for the
     * tree-view radio selector (root categories → selectable leaf types).
     */
    protected static function buildElementTypeTree(): array
    {
        $types = InfElementType::active()->orderBy('sort_order')->get();
        $typesById = $types->keyBy('id');

        $tree = [];
        foreach ($types as $type) {
            if ($type->parent_id === null) {
                $tree[] = static::buildElementTypeTreeNode($type, $typesById);
            }
        }

        return $tree;
    }

    protected static function buildElementTypeTreeNode(InfElementType $type, Collection $typesById): array
    {
        $children = $typesById->filter(fn (InfElementType $t) => $t->parent_id === $type->id)
            ->map(fn (InfElementType $child) => static::buildElementTypeTreeNode($child, $typesById))
            ->values()
            ->toArray();

        return [
            'id' => $type->id,
            'name' => $type->name,
            'color' => $type->color ?? '#6b7280',
            // Only non-root types are directly assignable to an element.
            'selectable' => $type->parent_id !== null,
            'children' => $children,
        ];
    }

    /**
     * Generate form fields for all attributes of the given element type.
     */
    protected static function getAttributeFields(?int $elementTypeId): array
    {
        if (! $elementTypeId) {
            return [];
        }

        $elementType = InfElementType::with('typeAttributes')->find($elementTypeId);
        if (! $elementType) {
            return [];
        }

        // Get all attributes including inherited ones
        $attributes = $elementType->getAllAttributes();

        if ($attributes->isEmpty()) {
            return [
                Forms\Components\Placeholder::make('no_attributes')
                    ->hiddenLabel()
                    ->content(__('railsky.infrastructure.messages.no_attributes_defined'))
                    ->columnSpanFull(),
            ];
        }

        // Group attributes by group_name
        $grouped = $attributes->groupBy(fn ($attr) => $attr->group_name ?? __('railsky.infrastructure.labels.general_attributes'));

        $fields = [];

        foreach ($grouped as $groupName => $groupAttributes) {
            // Add group header with unique key
            $fields[] = Forms\Components\Placeholder::make("group_header_{$elementTypeId}_{$groupName}")
                ->hiddenLabel()
                ->content(fn () => "<strong class='text-primary-600 dark:text-primary-400'>{$groupName}</strong>")
                ->extraAttributes(['class' => 'mt-4 border-b border-gray-200 dark:border-gray-700 pb-2'])
                ->columnSpanFull();

            foreach ($groupAttributes->sortBy('display_order') as $attribute) {
                $fields[] = static::createAttributeField($attribute, $elementTypeId);
            }
        }

        return $fields;
    }

    /**
     * Create a form field for a single attribute based on its data type.
     * The $elementTypeId is used to create unique keys for proper Livewire re-rendering.
     */
    protected static function createAttributeField(InfElementTypeAttribute $attribute, int $elementTypeId): mixed
    {
        $fieldName = "element_attributes.{$attribute->id}";
        $uniqueKey = "attr_{$elementTypeId}_{$attribute->id}";
        $label = $attribute->label;

        $field = match ($attribute->data_type) {
            InfElementTypeAttribute::TYPE_STRING => Forms\Components\TextInput::make($fieldName)
                ->label($label)
                ->maxLength(255)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_TEXT => Forms\Components\Textarea::make($fieldName)
                ->label($label)
                ->rows(3)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_INTEGER => Forms\Components\TextInput::make($fieldName)
                ->label($label)
                ->numeric()
                ->integer()
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_DECIMAL => Forms\Components\TextInput::make($fieldName)
                ->label($label)
                ->numeric()
                ->step($attribute->decimal_places ? pow(10, -$attribute->decimal_places) : 0.01)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_BOOLEAN => Forms\Components\Toggle::make($fieldName)
                ->label($label)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_DATE => Forms\Components\DatePicker::make($fieldName)
                ->label($label)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_DATETIME => Forms\Components\DateTimePicker::make($fieldName)
                ->label($label)
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_ENUM => Forms\Components\Radio::make($fieldName)
                ->label($label)
                ->options($attribute->enum_options_array)
                ->inline()
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_REFERENCE => Forms\Components\Select::make($fieldName)
                ->label($label)
                ->options(fn () => $attribute->reference_element_type_id
                    ? InfElement::where('element_type_id', $attribute->reference_element_type_id)
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn ($el) => [$el->id => $el->display_name])
                    : []
                )
                ->searchable()
                ->key($uniqueKey),

            InfElementTypeAttribute::TYPE_FILE,
            InfElementTypeAttribute::TYPE_IMAGE => Forms\Components\FileUpload::make($fieldName)
                ->label($label)
                ->directory('element-attributes')
                ->image($attribute->data_type === InfElementTypeAttribute::TYPE_IMAGE)
                ->key($uniqueKey),

            default => Forms\Components\TextInput::make($fieldName)
                ->label($label)
                ->key($uniqueKey),
        };

        // Add common configurations
        // Note: Required validation is handled manually in Create/Edit pages
        // because Filament's validation doesn't work well with dynamic nested fields
        if ($attribute->is_required) {
            // Mark visually as required but don't add validation rule here
            $field->markAsRequired();
        }

        if ($attribute->default_value !== null) {
            $field->default($attribute->default_value);
        }

        return $field;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(t('railsky.labels.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('elementType.name_de')
                    ->label(t('railsky.infrastructure.labels.element_type'))
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('km_from')
                    ->label(t('railsky.infrastructure.labels.km'))
                    ->formatStateUsing(fn (InfElement $record): string => $record->km_position)
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('state')
                    ->label(t('railsky.infrastructure.labels.state'))
                    ->colors([
                        'success' => InfElement::STATE_OPERATIONAL,
                        'info' => InfElement::STATE_PLANNED,
                        'warning' => InfElement::STATE_CLOSED,
                        'danger' => InfElement::STATE_DISMANTLED,
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfElement::STATE_OPERATIONAL => __('railsky.infrastructure.options.state.operational'),
                        InfElement::STATE_PLANNED => __('railsky.infrastructure.options.state.planned'),
                        InfElement::STATE_CLOSED => __('railsky.infrastructure.options.state.closed'),
                        InfElement::STATE_DISMANTLED => __('railsky.infrastructure.options.state.dismantled'),
                        default => $state,
                    }),

                Tables\Columns\IconColumn::make('has_coordinates')
                    ->label(t('railsky.infrastructure.labels.geo'))
                    ->boolean()
                    ->trueIcon('heroicon-o-map-pin')
                    ->falseIcon('heroicon-o-x-mark')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('parent.code')
                    ->label(t('railsky.infrastructure.labels.parent'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('is_external_reference')
                    ->label(t('railsky.infrastructure.labels.external'))
                    ->boolean()
                    ->trueIcon('heroicon-o-building-office')
                    ->falseIcon('heroicon-o-home')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('external_owner_name')
                    ->label(t('railsky.infrastructure.labels.external_owner'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('km_from')
            ->filters([
                Tables\Filters\SelectFilter::make('element_type_id')
                    ->label(t('railsky.infrastructure.labels.element_type'))
                    ->relationship('elementType', 'name_de')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('state')
                    ->label(t('railsky.infrastructure.labels.state'))
                    ->options([
                        InfElement::STATE_OPERATIONAL => __('railsky.infrastructure.options.state.operational'),
                        InfElement::STATE_PLANNED => __('railsky.infrastructure.options.state.planned'),
                        InfElement::STATE_CLOSED => __('railsky.infrastructure.options.state.closed'),
                        InfElement::STATE_DISMANTLED => __('railsky.infrastructure.options.state.dismantled'),
                    ])
                    ->default(InfElement::STATE_OPERATIONAL),

                Tables\Filters\TernaryFilter::make('has_coordinates')
                    ->label(t('railsky.infrastructure.labels.has_coordinates'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('latitude')->whereNotNull('longitude'),
                        false: fn (Builder $query) => $query->whereNull('latitude')->orWhereNull('longitude'),
                    ),

                Tables\Filters\TernaryFilter::make('is_external_reference')
                    ->label(t('railsky.infrastructure.labels.ownership'))
                    ->placeholder(__('railsky.infrastructure.filters.all_elements'))
                    ->trueLabel(__('railsky.infrastructure.filters.external_only'))
                    ->falseLabel(__('railsky.infrastructure.filters.own_only')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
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
            RelationManagers\AttributeValuesRelationManager::class,
            RelationManagers\DefectsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfElements::route('/'),
            'create' => Pages\CreateInfElement::route('/create'),
            'view' => Pages\ViewInfElement::route('/{record}'),
            'edit' => Pages\EditInfElement::route('/{record}/edit'),
            'inspection-timeline' => Pages\ElementInspectionTimeline::route('/{record}/inspection-timeline'),
        ];
    }
}
