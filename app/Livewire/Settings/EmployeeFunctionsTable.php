<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeFunctionsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Mitarbeiterfunktionen';
    }

    public function table(Table $table): Table
    {
        $modelClass = \App\Models\EmployeeFunction::class;

        return $table
            ->query(\App\Models\EmployeeFunction::query())
            ->modelLabel('Mitarbeiterfunktion')
            ->pluralModelLabel('Mitarbeiterfunktionen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                IconColumn::make('is_safety_critical')->label('Sicherheitskritisch')->boolean(),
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
            Toggle::make('is_safety_critical')->label('Sicherheitskritisch'),
        ];
    }
}
