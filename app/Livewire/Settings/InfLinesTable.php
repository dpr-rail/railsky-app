<?php

namespace App\Livewire\Settings;

use App\Models\InfLine;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfLinesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Strecken (Linien)';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfLine::query())
            ->modelLabel('Strecke')
            ->pluralModelLabel('Strecken')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('line_category')->label('Kategorie')->sortable(),
                TextColumn::make('infrastructure_manager')->label('Infrastrukturbetreiber'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfLine::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('infrastructure_manager')->label('Infrastrukturbetreiber')->maxLength(255),
            Select::make('line_category')->label('Kategorie')->options([
                'main' => 'Hauptbahn',
                'branch' => 'Nebenbahn',
                'industrial' => 'Industriebahn',
            ]),
            Select::make('travel_time_calculation_method')
                ->label('Fahrzeitermittlung')
                ->options([
                    InfLine::CALC_METHOD_FIXED_TEMPLATE => 'Feste Fahrzeit-Vorlagen',
                    InfLine::CALC_METHOD_PHYSICS => 'Physikalische Berechnung',
                ])
                ->default(InfLine::CALC_METHOD_FIXED_TEMPLATE)
                ->required()
                ->live(),
            TextInput::make('default_allowance_percent')
                ->label('Regelzeitbeigabe')
                ->numeric()
                ->step(0.1)
                ->suffix('%')
                ->default(3.0)
                ->visible(fn (Get $get) => $get('travel_time_calculation_method') === InfLine::CALC_METHOD_PHYSICS),
            TextInput::make('default_engineering_allowance_s')
                ->label('Betriebliche Zuschlagszeit')
                ->numeric()
                ->suffix('s')
                ->default(0)
                ->visible(fn (Get $get) => $get('travel_time_calculation_method') === InfLine::CALC_METHOD_PHYSICS),
        ];
    }
}
