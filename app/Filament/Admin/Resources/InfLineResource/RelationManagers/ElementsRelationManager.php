<?php

namespace App\Filament\Admin\Resources\InfLineResource\RelationManagers;

use App\Models\InfElement;
use App\Models\InfElementType;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ElementsRelationManager extends RelationManager
{
    protected static string $relationship = 'elements';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.resources.element.plural_label');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.infrastructure.sections.element_details'))
                    ->schema([
                        Forms\Components\Select::make('element_type_id')
                            ->label(__('railsky.infrastructure.labels.element_type'))
                            ->options(fn () => InfElementType::active()
                                ->whereNotNull('parent_id')
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn ($type) => [$type->id => $type->full_path])
                            )
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live(),

                        Forms\Components\Select::make('parent_id')
                            ->label(__('railsky.infrastructure.labels.parent_element'))
                            ->options(fn () => $this->getOwnerRecord()->elements()
                                ->orderBy('km_from')
                                ->get()
                                ->mapWithKeys(fn ($el) => [$el->id => "{$el->code} - {$el->name}"])
                            )
                            ->searchable()
                            ->preload()
                            ->helperText(t('railsky.infrastructure.help.parent_element')),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100),

                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name'))
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.position'))
                    ->schema([
                        Forms\Components\TextInput::make('km_from')
                            ->label(__('railsky.infrastructure.labels.km_from'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->required(),

                        Forms\Components\TextInput::make('km_to')
                            ->label(__('railsky.infrastructure.labels.km_to'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km'),

                        Forms\Components\TextInput::make('latitude')
                            ->label(__('railsky.infrastructure.labels.latitude'))
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-90)
                            ->maxValue(90),

                        Forms\Components\TextInput::make('longitude')
                            ->label(__('railsky.infrastructure.labels.longitude'))
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-180)
                            ->maxValue(180),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.status_validity'))
                    ->schema([
                        Forms\Components\Select::make('state')
                            ->label(__('railsky.infrastructure.labels.state'))
                            ->options([
                                InfElement::STATE_OPERATIONAL => __('railsky.infrastructure.options.state.operational'),
                                InfElement::STATE_PLANNED => __('railsky.infrastructure.options.state.planned'),
                                InfElement::STATE_CLOSED => __('railsky.infrastructure.options.state.closed'),
                                InfElement::STATE_DISMANTLED => __('railsky.infrastructure.options.state.dismantled'),
                            ])
                            ->default(InfElement::STATE_OPERATIONAL)
                            ->required(),

                        Forms\Components\DatePicker::make('valid_from')
                            ->label(__('railsky.labels.valid_from')),

                        Forms\Components\DatePicker::make('valid_to')
                            ->label(__('railsky.labels.valid_to')),
                    ])->columns(3),

                Section::make(__('railsky.labels.notes'))
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->collapsible(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('km_from')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('elementType.name_de')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('km_from')
                    ->label(__('railsky.infrastructure.labels.km'))
                    ->formatStateUsing(fn (InfElement $record): string => $record->km_position)
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('state')
                    ->label(__('railsky.infrastructure.labels.state'))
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
                    ->label(__('railsky.infrastructure.labels.geo'))
                    ->boolean()
                    ->trueIcon('heroicon-o-map-pin')
                    ->falseIcon('heroicon-o-x-mark'),

                Tables\Columns\TextColumn::make('parent.code')
                    ->label(__('railsky.infrastructure.labels.parent'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('element_type_id')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->relationship('elementType', 'name_de')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('state')
                    ->label(__('railsky.infrastructure.labels.state'))
                    ->options([
                        InfElement::STATE_OPERATIONAL => __('railsky.infrastructure.options.state.operational'),
                        InfElement::STATE_PLANNED => __('railsky.infrastructure.options.state.planned'),
                        InfElement::STATE_CLOSED => __('railsky.infrastructure.options.state.closed'),
                        InfElement::STATE_DISMANTLED => __('railsky.infrastructure.options.state.dismantled'),
                    ]),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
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
}
