<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProfessionalExperienceTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Berufserfahrungstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = \App\Models\ProfessionalExperienceType::class;

        return $table
            ->query(\App\Models\ProfessionalExperienceType::query())
            ->modelLabel('Berufserfahrungstyp')
            ->pluralModelLabel('Berufserfahrungstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('sort_order')->label('Reihenfolge')->sortable(),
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
            TextInput::make('sort_order')->label('Reihenfolge')->numeric()->default(0),
        ];
    }
}
