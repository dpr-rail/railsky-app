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
                    'I' => 'I (Richtung / rechts der Bahn)',
                    'II' => 'II (Richtung / links der Bahn)',
                    'III' => 'III (Gegenrichtung / rechts der Bahn)',
                    'IV' => 'IV (Gegenrichtung / links der Bahn)',
                ])
                ->required()
                ->live(),

            TextInput::make('row_index')
                ->label(__('railsky.infrastructure.level_crossing.fields.row_index'))
                ->numeric()
                ->default(0)
                ->required(),

            TextInput::make('d_m')
                ->label('d [m] (Abstand Fahrzeug vom Gleis)')
                ->numeric()
                ->step(0.1)
                ->suffix('m'),

            TextInput::make('vst_kmh')
                ->label('v_St [km/h] (Straßengeschwindigkeit)')
                ->numeric()
                ->step(1)
                ->suffix('km/h'),

            TextInput::make('ia_m')
                ->label('I_a [m] (Sichtweite 2. Anwandlung)')
                ->numeric()
                ->step(0.1)
                ->suffix('m'),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.nach_aufnahme'))
                ->columns(2)
                ->schema([
                    TextInput::make('sa_soll_m')
                        ->label('sa Soll [m]')
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m')
                        ->helperText(__('railsky.infrastructure.level_crossing.help.sa_soll')),

                    TextInput::make('sa_ist_current_m')
                        ->label('sa Ist [m]')
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m')
                        ->live(onBlur: true),

                    TextInput::make('veue_current_kmh')
                        ->label('mögliche VEÜ [km/h]')
                        ->numeric()
                        ->suffix('km/h'),

                    TextInput::make('erforderl_sa_current_m')
                        ->label('erforderl. sa für VEÜ [m]')
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),
                ]),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.nach_sichtverbesserung'))
                ->columns(2)
                ->schema([
                    TextInput::make('sa_ist_improved_m')
                        ->label('sa Ist nach Verbesserung [m]')
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),

                    TextInput::make('veue_improved_kmh')
                        ->label('mögliche VEÜ nach Verbesserung [km/h]')
                        ->numeric()
                        ->suffix('km/h'),

                    TextInput::make('erforderl_sa_improved_m')
                        ->label('erforderl. sa nach Verbesserung [m]')
                        ->numeric()
                        ->step(0.1)
                        ->suffix('m'),
                ]),

            Select::make('calculation_type')
                ->label(__('railsky.infrastructure.level_crossing.fields.calculation_type'))
                ->options([
                    'strasse' => 'Öffentliche Straße / Wirtschaftsweg',
                    'privatweg' => 'Privatweg / Feldweg',
                    'fussweg' => 'Fußweg',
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
                    ->label('Quadrant')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'I', 'II' => 'primary',
                        'III', 'IV' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('row_index')
                    ->label('Nr.')
                    ->sortable(),

                TextColumn::make('d_m')
                    ->label('d [m]')
                    ->suffix(' m'),

                TextColumn::make('vst_kmh')
                    ->label('v_St')
                    ->suffix(' km/h'),

                TextColumn::make('sa_soll_m')
                    ->label('sa Soll [m]')
                    ->numeric(1)
                    ->suffix(' m'),

                TextColumn::make('sa_ist_current_m')
                    ->label('sa Ist [m]')
                    ->numeric(1)
                    ->suffix(' m')
                    ->color(fn ($record) => match ($record?->sight_status) {
                        'green' => 'success',
                        'yellow' => 'warning',
                        'red' => 'danger',
                        default => null,
                    }),

                TextColumn::make('veue_current_kmh')
                    ->label('mögl. VEÜ')
                    ->suffix(' km/h'),

                TextColumn::make('measured_at')
                    ->label('Aufnahme')
                    ->date('d.m.Y')
                    ->toggleable(),
            ])
            ->defaultSort('quadrant')
            ->actions([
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
