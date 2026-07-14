<?php

namespace App\Filament\Admin\Resources\InfElementTypeResource\RelationManagers;

use App\Models\InfElementType;
use App\Models\InfElementTypeAttribute;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class TypeAttributesRelationManager extends RelationManager
{
    protected static string $relationship = 'typeAttributes';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.resources.element_type_attribute.plural_label');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.infrastructure.sections.attribute_details'))
                    ->schema([
                        Forms\Components\TextInput::make('attribute_code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100)
                            ->alphaDash()
                            ->placeholder('max_speed')
                            ->disabled(fn (?InfElementTypeAttribute $record): bool => $record?->is_system_attribute ?? false),

                        Forms\Components\TextInput::make('label_de')
                            ->label(__('railsky.labels.label_de'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('label_en')
                            ->label(__('railsky.labels.label_en'))
                            ->maxLength(255),

                        Forms\Components\Select::make('data_type')
                            ->label(__('railsky.infrastructure.labels.data_type'))
                            ->options([
                                InfElementTypeAttribute::TYPE_STRING => __('railsky.infrastructure.options.data_type.string'),
                                InfElementTypeAttribute::TYPE_TEXT => __('railsky.infrastructure.options.data_type.text'),
                                InfElementTypeAttribute::TYPE_INTEGER => __('railsky.infrastructure.options.data_type.integer'),
                                InfElementTypeAttribute::TYPE_DECIMAL => __('railsky.infrastructure.options.data_type.decimal'),
                                InfElementTypeAttribute::TYPE_BOOLEAN => __('railsky.infrastructure.options.data_type.boolean'),
                                InfElementTypeAttribute::TYPE_DATE => __('railsky.infrastructure.options.data_type.date'),
                                InfElementTypeAttribute::TYPE_DATETIME => __('railsky.infrastructure.options.data_type.datetime'),
                                InfElementTypeAttribute::TYPE_ENUM => __('railsky.infrastructure.options.data_type.enum'),
                                InfElementTypeAttribute::TYPE_REFERENCE => __('railsky.infrastructure.options.data_type.reference'),
                                InfElementTypeAttribute::TYPE_FILE => __('railsky.infrastructure.options.data_type.file'),
                                InfElementTypeAttribute::TYPE_IMAGE => __('railsky.infrastructure.options.data_type.image'),
                            ])
                            ->required()
                            ->live()
                            ->disabled(fn (?InfElementTypeAttribute $record): bool => $record?->is_system_attribute ?? false),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.enum_options'))
                    ->schema([
                        Forms\Components\Repeater::make('enum_options')
                            ->label(__('railsky.infrastructure.labels.enum_options'))
                            ->schema([
                                Forms\Components\TextInput::make('value')
                                    ->label(__('railsky.labels.value'))
                                    ->required()
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('label_de')
                                    ->label(__('railsky.labels.label_de'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('label_en')
                                    ->label(__('railsky.labels.label_en'))
                                    ->maxLength(255),
                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel(__('railsky.infrastructure.actions.add_option'))
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label_de'] ?? $state['value'] ?? null),
                    ])
                    ->visible(fn (Get $get): bool => $get('data_type') === InfElementTypeAttribute::TYPE_ENUM),

                Section::make(__('railsky.infrastructure.sections.reference_settings'))
                    ->schema([
                        Forms\Components\Select::make('reference_element_type_id')
                            ->label(__('railsky.infrastructure.labels.reference_element_type'))
                            ->options(fn () => InfElementType::active()
                                ->orderBy('name_de')
                                ->pluck('name_de', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])
                    ->visible(fn (Get $get): bool => $get('data_type') === InfElementTypeAttribute::TYPE_REFERENCE),

                Section::make(__('railsky.infrastructure.sections.decimal_settings'))
                    ->schema([
                        Forms\Components\TextInput::make('decimal_places')
                            ->label(__('railsky.infrastructure.labels.decimal_places'))
                            ->numeric()
                            ->default(2)
                            ->minValue(0)
                            ->maxValue(10),
                    ])
                    ->visible(fn (Get $get): bool => $get('data_type') === InfElementTypeAttribute::TYPE_DECIMAL),

                Section::make(__('railsky.infrastructure.sections.attribute_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_required')
                            ->label(__('railsky.labels.required'))
                            ->default(false),

                        Forms\Components\TextInput::make('default_value')
                            ->label(__('railsky.labels.default_value'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('group_name')
                            ->label(__('railsky.infrastructure.labels.group_name'))
                            ->maxLength(100)
                            ->helperText(t('railsky.infrastructure.help.attribute_group')),

                        Forms\Components\TextInput::make('display_order')
                            ->label(__('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.visibility_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('show_in_list')
                            ->label(__('railsky.infrastructure.labels.show_in_list'))
                            ->default(false),

                        Forms\Components\Toggle::make('show_in_map_popup')
                            ->label(__('railsky.infrastructure.labels.show_in_map_popup'))
                            ->default(true),

                        Forms\Components\Toggle::make('show_in_vzg')
                            ->label(__('railsky.infrastructure.labels.show_in_vzg'))
                            ->default(false),
                    ])->columns(3),

                Section::make(__('railsky.infrastructure.sections.system_info'))
                    ->schema([
                        Forms\Components\Placeholder::make('is_system_attribute_info')
                            ->label(__('railsky.infrastructure.labels.system_attribute'))
                            ->content(fn (?InfElementTypeAttribute $record): string => $record?->is_system_attribute
                                ? __('railsky.infrastructure.info.system_attribute_readonly')
                                : __('railsky.infrastructure.info.user_attribute')
                            ),
                    ])
                    ->visible(fn (?InfElementTypeAttribute $record): bool => $record !== null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label_de')
            ->columns([
                Tables\Columns\TextColumn::make('attribute_code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('label_de')
                    ->label(__('railsky.labels.label_de'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('data_type')
                    ->label(__('railsky.infrastructure.labels.data_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("railsky.infrastructure.options.data_type.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        InfElementTypeAttribute::TYPE_ENUM => 'info',
                        InfElementTypeAttribute::TYPE_REFERENCE => 'warning',
                        InfElementTypeAttribute::TYPE_BOOLEAN => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('is_required')
                    ->label(__('railsky.labels.required'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_system_attribute')
                    ->label(__('railsky.infrastructure.labels.system'))
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open'),

                Tables\Columns\TextColumn::make('group_name')
                    ->label(__('railsky.infrastructure.labels.group'))
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('display_order')
                    ->label(__('railsky.labels.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('display_order')
            ->filters([
                Tables\Filters\SelectFilter::make('data_type')
                    ->label(__('railsky.infrastructure.labels.data_type'))
                    ->options([
                        InfElementTypeAttribute::TYPE_STRING => __('railsky.infrastructure.options.data_type.string'),
                        InfElementTypeAttribute::TYPE_ENUM => __('railsky.infrastructure.options.data_type.enum'),
                        InfElementTypeAttribute::TYPE_BOOLEAN => __('railsky.infrastructure.options.data_type.boolean'),
                        InfElementTypeAttribute::TYPE_INTEGER => __('railsky.infrastructure.options.data_type.integer'),
                        InfElementTypeAttribute::TYPE_DECIMAL => __('railsky.infrastructure.options.data_type.decimal'),
                    ]),

                Tables\Filters\TernaryFilter::make('is_required')
                    ->label(__('railsky.labels.required')),

                Tables\Filters\TernaryFilter::make('is_system_attribute')
                    ->label(__('railsky.infrastructure.labels.system_attribute')),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['is_system_attribute'] = false;

                        return $data;
                    }),
            ])
            ->recordActions([

                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->visible(fn (InfElementTypeAttribute $record): bool => ! $record->is_system_attribute && $record->can_delete)
                    ->before(function (InfElementTypeAttribute $record) {
                        if ($record->is_system_attribute) {
                            Notification::make()
                                ->danger()
                                ->title(__('railsky.infrastructure.errors.cannot_delete_system_attribute'))
                                ->send();

                            return false;
                        }
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->before(function ($records) {
                            foreach ($records as $record) {
                                if ($record->is_system_attribute) {
                                    Notification::make()
                                        ->danger()
                                        ->title(__('railsky.infrastructure.errors.cannot_delete_system_attribute'))
                                        ->send();

                                    return false;
                                }
                            }
                        }),
                ]),
            ]);
    }
}
