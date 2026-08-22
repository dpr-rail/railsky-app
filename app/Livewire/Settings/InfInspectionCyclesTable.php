<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfInspectionCycleResource;
use App\Models\InfInspectionCycle;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfInspectionCyclesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Prüfzyklen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfInspectionCycle::query())
            ->modelLabel('Prüfzyklus')
            ->pluralModelLabel('Prüfzyklen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfInspectionCycle::class)
                    ->form($this->resourceForm(InfInspectionCycleResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfInspectionCycleResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
