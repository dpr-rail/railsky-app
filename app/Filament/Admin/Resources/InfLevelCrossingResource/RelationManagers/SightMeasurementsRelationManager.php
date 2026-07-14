<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\RelationManagers;

use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SightMeasurementsRelationManager extends RelationManager
{
    protected static string $relationship = 'sightMeasurements';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.level_crossing.tabs.sight_measurements');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('quadrant')
                ->label(__('railsky.infrastructure.level_crossing.fields.quadrant'))
                ->options([
                    'I' => __('railsky.infrastructure.level_crossing.options.quadrant_description.I'),
                    'II' => __('railsky.infrastructure.level_crossing.options.quadrant_description.II'),
                    'III' => __('railsky.infrastructure.level_crossing.options.quadrant_description.III'),
                    'IV' => __('railsky.infrastructure.level_crossing.options.quadrant_description.IV'),
                ])
                ->required()
                ->live(),

            TextInput::make('row_index')
                ->label(__('railsky.infrastructure.level_crossing.fields.row_index'))
                ->numeric()
                ->default(0)
                ->required(),

            TextInput::make('d_m')
                ->label(__('railsky.infrastructure.level_crossing.fields.d_m'))
                ->numeric()
                ->step(0.1)
                ->suffix('m'),

            TextInput::make('vst_kmh')
                ->label(__('railsky.infrastructure.level_crossing.fields.vst_kmh'))
                ->numeric()
                ->step(1)
                ->suffix('km/h'),

            TextInput::make('ia_m')
                ->label(__('railsky.infrastructure.level_crossing.fields.ia_m'))
                ->numeric()
                ->step(0.1)
                ->suffix('m'),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.nach_aufnahme'))
                ->columns(2)
                ->schema([
                    TextInput::make('sa_soll_m')
                        ->label(__('railsky.infrastructure.level_crossing.fields.sa_soll_m'))
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m')
                        ->helperText(t('railsky.infrastructure.level_crossing.help.sa_soll')),

                    TextInput::make('sa_ist_current_m')
                        ->label(__('railsky.infrastructure.level_crossing.fields.sa_ist_current_m'))
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m')
                        ->live(onBlur: true),

                    TextInput::make('veue_current_kmh')
                        ->label(__('railsky.infrastructure.level_crossing.fields.veue_current_kmh'))
                        ->numeric()
                        ->suffix('km/h'),

                    TextInput::make('erforderl_sa_current_m')
                        ->label(__('railsky.infrastructure.level_crossing.fields.erforderl_sa_current_m'))
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),
                ]),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.nach_sichtverbesserung'))
                ->columns(2)
                ->schema([
                    TextInput::make('sa_ist_improved_m')
                        ->label(__('railsky.infrastructure.level_crossing.fields.sa_ist_improved_m'))
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),

                    TextInput::make('veue_improved_kmh')
                        ->label(__('railsky.infrastructure.level_crossing.fields.veue_improved_kmh'))
                        ->numeric()
                        ->suffix('km/h'),

                    TextInput::make('erforderl_sa_improved_m')
                        ->label(__('railsky.infrastructure.level_crossing.fields.erforderl_sa_improved_m'))
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),
                ]),

            Select::make('calculation_type')
                ->label(__('railsky.infrastructure.level_crossing.fields.calculation_type'))
                ->options([
                    'strasse' => __('railsky.infrastructure.level_crossing.calc_type.strasse'),
                    'privatweg' => __('railsky.infrastructure.level_crossing.calc_type.privatweg'),
                    'fussweg' => __('railsky.infrastructure.level_crossing.calc_type.fussweg'),
                ])
                ->default('strasse')
                ->required(),

            DatePicker::make('measured_at')
                ->label(__('railsky.infrastructure.level_crossing.fields.measured_at')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('quadrant')
                    ->label(__('railsky.infrastructure.level_crossing.fields.quadrant'))
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'I', 'II' => 'primary',
                        'III', 'IV' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('row_index')
                    ->label(__('railsky.infrastructure.level_crossing.labels.row_number_short'))
                    ->sortable(),

                TextColumn::make('d_m')
                    ->label(__('railsky.infrastructure.level_crossing.fields.d_m_short'))
                    ->suffix(' m'),

                TextColumn::make('vst_kmh')
                    ->label(__('railsky.infrastructure.level_crossing.fields.vst_kmh_short'))
                    ->suffix(' km/h'),

                TextColumn::make('sa_soll_m')
                    ->label(__('railsky.infrastructure.level_crossing.fields.sa_soll_m'))
                    ->numeric(1)
                    ->suffix(' m'),

                TextColumn::make('sa_ist_current_m')
                    ->label(__('railsky.infrastructure.level_crossing.fields.sa_ist_current_m'))
                    ->numeric(1)
                    ->suffix(' m')
                    ->color(fn ($record) => match ($record?->sight_status) {
                        'green' => 'success',
                        'yellow' => 'warning',
                        'red' => 'danger',
                        default => null,
                    }),

                TextColumn::make('veue_current_kmh')
                    ->label(__('railsky.infrastructure.level_crossing.fields.veue_current_kmh_short'))
                    ->suffix(' km/h'),

                TextColumn::make('measured_at')
                    ->label(__('railsky.infrastructure.level_crossing.fields.measured_at'))
                    ->date('d.m.Y')
                    ->toggleable(),
            ])
            ->defaultSort('quadrant')
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
