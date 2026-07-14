<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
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
        $modelClass = \App\Models\TrainingContentType::class;

        return $table
            ->query(\App\Models\TrainingContentType::query())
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
            TextInput::make('measurement_unit')->label('Maßeinheit')->maxLength(50),
        ];
    }
}
