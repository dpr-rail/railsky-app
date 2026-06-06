<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeploymentLocationsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Einsatzstellen';
    }

    public function table(Table $table): Table
    {
        $modelClass = \App\Models\DeploymentLocation::class;

        return $table
            ->query(\App\Models\DeploymentLocation::query())
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('operationalDivision.name')->label('Betriebsteil')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->getFormSchema()),
            ])
            ->actions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('code')->label('Code')->required()->maxLength(20),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('description')->label('Beschreibung')->maxLength(500),
        ];
    }
}
