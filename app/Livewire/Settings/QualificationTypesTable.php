<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\QualificationTypeResource;
use App\Models\QualificationType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QualificationTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Qualifikationstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = QualificationType::class;

        return $table
            ->query(QualificationType::query())
            ->modelLabel('Qualifikationstyp')
            ->pluralModelLabel('Qualifikationstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('category')->label('Kategorie')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(QualificationTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(QualificationTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
