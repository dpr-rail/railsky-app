<?php

namespace App\Filament\Admin\Resources\InfInspectionChecklistResource\Pages;

use App\Filament\Admin\Resources\InfInspectionChecklistResource;
use App\Models\InfInspectionEvent;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ManageChecklistItems extends ManageRelatedRecords
{
    protected static string $resource = InfInspectionChecklistResource::class;

    protected static string $relationship = 'items';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.checklist_item.plural_label');
    }

    public function getTitle(): string
    {
        return __('railsky.inspection.resources.checklist_item.plural_label');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => static::getResource()::getUrl('edit', ['record' => $this->record->id])),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $checklist = $this->record;

        return $schema->schema([
            Section::make(__('railsky.inspection.resources.checklist_item.label'))
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label(__('railsky.labels.code'))
                        ->maxLength(100)
                        ->nullable(),

                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('railsky.labels.sort_order'))
                        ->numeric()
                        ->default(0),

                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.fields.name'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('name_de')
                        ->label('Name (Deutsch)')
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('description')
                        ->label(__('railsky.fields.description'))
                        ->rows(2)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('description_de')
                        ->label('Beschreibung (Deutsch)')
                        ->rows(2)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('item_type')
                        ->label(__('railsky.inspection.labels.item_type'))
                        ->options([
                            'check' => __('railsky.inspection.options.item_type.check'),
                            'measurement' => __('railsky.inspection.options.item_type.measurement'),
                        ])
                        ->default('check')
                        ->required()
                        ->live(),
                ])->columns(2),

            Section::make(__('railsky.inspection.sections.options'))
                ->schema([
                    Forms\Components\Toggle::make('is_required')
                        ->label(__('railsky.inspection.labels.is_required'))
                        ->default(true),

                    Forms\Components\Toggle::make('allows_comment')
                        ->label(__('railsky.inspection.labels.allows_comment'))
                        ->default(true),

                    Forms\Components\Toggle::make('allows_photo')
                        ->label(__('railsky.inspection.labels.allows_photo'))
                        ->default(true),

                    Forms\Components\Toggle::make('allows_document')
                        ->label(__('railsky.inspection.labels.allows_document'))
                        ->default(true),
                ])->columns(4),

            Section::make(__('railsky.inspection.sections.measurement_settings'))
                ->visible(fn (Get $get) => $get('item_type') === 'measurement')
                ->schema([
                    Forms\Components\Select::make('unit')
                        ->label(__('railsky.inspection.labels.unit'))
                        ->options([
                            'mm' => __('railsky.inspection.options.unit.mm'),
                            'cm' => __('railsky.inspection.options.unit.cm'),
                            'm' => __('railsky.inspection.options.unit.m'),
                            's' => __('railsky.inspection.options.unit.s'),
                            'ms' => __('railsky.inspection.options.unit.ms'),
                            'custom' => __('railsky.inspection.options.unit.custom'),
                        ])
                        ->live()
                        ->nullable(),

                    Forms\Components\TextInput::make('unit_label')
                        ->label(__('railsky.inspection.labels.unit_label'))
                        ->maxLength(50)
                        ->visible(fn (Get $get) => $get('unit') === 'custom')
                        ->nullable(),

                    Forms\Components\TextInput::make('decimal_places')
                        ->label(__('railsky.inspection.labels.decimal_places'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(6)
                        ->default(2),
                ])->columns(3),

            Section::make('SR100 – '.__('railsky.inspection.labels.sr100_hint'))
                ->visible(fn (Get $get) => $get('item_type') === 'measurement')
                ->description(t('railsky.inspection.help.sr100'))
                ->schema([
                    Forms\Components\TextInput::make('sr100_lower')
                        ->label(__('railsky.inspection.labels.sr100_lower'))
                        ->numeric()
                        ->step(0.0001)
                        ->nullable(),

                    Forms\Components\TextInput::make('sr100_upper')
                        ->label(__('railsky.inspection.labels.sr100_upper'))
                        ->numeric()
                        ->step(0.0001)
                        ->nullable(),
                ])->columns(2)
                ->collapsed(),

            Section::make('SRLIM – '.__('railsky.inspection.labels.srlim_hint'))
                ->visible(fn (Get $get) => $get('item_type') === 'measurement')
                ->description(t('railsky.inspection.help.srlim'))
                ->schema([
                    Forms\Components\TextInput::make('srlim_lower')
                        ->label(__('railsky.inspection.labels.srlim_lower'))
                        ->numeric()
                        ->step(0.0001)
                        ->nullable(),

                    Forms\Components\TextInput::make('srlim_upper')
                        ->label(__('railsky.inspection.labels.srlim_upper'))
                        ->numeric()
                        ->step(0.0001)
                        ->nullable(),
                ])->columns(2)
                ->collapsed(),

            Section::make(__('railsky.inspection.labels.applicable_events'))
                ->schema([
                    Forms\Components\Select::make('inspectionEvents')
                        ->label(__('railsky.inspection.labels.applicable_events'))
                        ->multiple()
                        ->relationship('inspectionEvents', 'name')
                        ->options(
                            InfInspectionEvent::whereHas('inspectionCycle', fn ($q) => $q->where('element_type_id', $checklist->element_type_id)
                            )->pluck('name', 'id')
                        )
                        ->helperText(t('railsky.inspection.help.applicable_events'))
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->limit(60),

                Tables\Columns\BadgeColumn::make('item_type')
                    ->label(__('railsky.inspection.labels.item_type'))
                    ->colors([
                        'primary' => 'check',
                        'warning' => 'measurement',
                    ])
                    ->formatStateUsing(fn ($state) => __("railsky.inspection.options.item_type.{$state}")),

                Tables\Columns\IconColumn::make('is_required')
                    ->label(__('railsky.inspection.labels.is_required'))
                    ->boolean()
                    ->trueIcon('heroicon-o-star')
                    ->falseIcon('heroicon-o-minus'),

                Tables\Columns\TextColumn::make('unit')
                    ->label(__('railsky.inspection.labels.unit'))
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state, $record) => $state === 'custom'
                        ? ($record->unit_label ?: '—')
                        : ($state ? __("railsky.inspection.options.unit.{$state}") : '—')),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->recordActions([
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
