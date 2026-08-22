<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use App\Models\MonitoringEventType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringEventTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Überwachungsereignistypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MonitoringEventType::query())
            ->modelLabel('Überwachungsereignistyp')
            ->pluralModelLabel('Überwachungsereignistypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(MonitoringEventType::class)
                    ->form($this->resourceForm(MonitoringEventTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(MonitoringEventTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
