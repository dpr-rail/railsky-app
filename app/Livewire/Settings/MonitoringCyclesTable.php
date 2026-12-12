<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use App\Models\MonitoringCycle;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringCyclesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Überwachungszyklen';
    }

    public function table(Table $table): Table
    {
        $modelClass = MonitoringCycle::class;

        return $table
            ->query(MonitoringCycle::query())
            ->modelLabel('Überwachungszyklus')
            ->pluralModelLabel('Überwachungszyklen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('frequency_months')->label('Frequenz (Monate)')->sortable(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(MonitoringCycleResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(MonitoringCycleResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
