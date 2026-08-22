<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfTravelTimeResource;
use App\Models\InfTravelTime;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfTravelTimesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrzeiten';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTravelTime::query()->with(['line', 'fromElement']))
            ->modelLabel('Fahrzeit')
            ->pluralModelLabel('Fahrzeiten')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('fromElement.name')->label('Von')->searchable(),
                TextColumn::make('travel_time_minutes')->label('Fahrzeit (Min.)')->sortable(),
                TextColumn::make('travel_time_freight_minutes')->label('Güterverkehr (Min.)')->sortable(),
                TextColumn::make('valid_from')->label('Gültig ab')->date('d.m.Y')->sortable(),
                TextColumn::make('valid_to')->label('Gültig bis')->date('d.m.Y'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfTravelTime::class)
                    ->form($this->resourceForm(InfTravelTimeResource::class, 'settingsForm')),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfTravelTimeResource::class, 'settingsForm')),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('valid_from', 'desc');
    }
}
