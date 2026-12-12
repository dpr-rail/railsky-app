<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\EmployeeFunctionResource;
use App\Models\EmployeeFunction;
use Filament\Actions;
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
        $modelClass = EmployeeFunction::class;

        return $table
            ->query(EmployeeFunction::query())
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
                    ->form($this->resourceForm(EmployeeFunctionResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(EmployeeFunctionResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
