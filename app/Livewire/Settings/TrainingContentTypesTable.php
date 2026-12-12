<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingContentTypeResource;
use App\Models\TrainingContentType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingContentTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ausbildungsinhaltstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = TrainingContentType::class;

        return $table
            ->query(TrainingContentType::query())
            ->modelLabel('Ausbildungsinhaltstyp')
            ->pluralModelLabel('Ausbildungsinhaltstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('measurement_unit')->label('Maßeinheit'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(TrainingContentTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(TrainingContentTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
