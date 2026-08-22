<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use App\Models\ActionPlanTaskType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActionPlanTaskTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Aktionsplan-Aufgabentypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ActionPlanTaskType::query())
            ->modelLabel('Aktionsplan-Aufgabentyp')
            ->pluralModelLabel('Aktionsplan-Aufgabentypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('category')->label('Kategorie')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(ActionPlanTaskType::class)
                    ->form($this->resourceForm(ActionPlanTaskTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(ActionPlanTaskTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
