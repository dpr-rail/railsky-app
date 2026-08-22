<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\MonitoringEventResource;
use App\Models\MonitoringEvent;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringEventsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Überwachungsereignisse';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MonitoringEvent::query())
            ->modelLabel('Überwachungsereignis')
            ->pluralModelLabel('Überwachungsereignisse')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('monitoringCycle.name')->label('Zyklus')->sortable(),
                IconColumn::make('is_mandatory')->label('Pflicht')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(MonitoringEvent::class)
                    ->form($this->resourceForm(MonitoringEventResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(MonitoringEventResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }
}
