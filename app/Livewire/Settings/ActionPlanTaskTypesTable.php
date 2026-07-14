<?php

namespace App\Livewire\Settings;

use App\Models\ActionPlanTaskType;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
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
            TextInput::make('name')->label('Name (DE)')->required()->maxLength(255),
            TextInput::make('name_de')->label('Name DE')->maxLength(255),
            TextInput::make('category')->label('Kategorie')->maxLength(100),
        ];
    }
}
