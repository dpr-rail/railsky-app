<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\LearningUnitTypeResource;
use App\Models\LearningUnitType;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LearningUnitTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Lerneinheitstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = LearningUnitType::class;

        return $table
            ->query(LearningUnitType::query())
            ->modelLabel('Lerneinheitstyp')
            ->pluralModelLabel('Lerneinheitstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(LearningUnitTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(LearningUnitTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
