<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource;
use App\Models\EmployeeFieldRequirement;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeFieldRequirementsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Pflichtfeld-Konfiguration je Funktion';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(EmployeeFieldRequirement::query()->with('employeeFunction'))
            ->modelLabel('Pflichtfeld-Konfiguration')
            ->pluralModelLabel('Pflichtfeld-Konfigurationen')
            ->columns([
                TextColumn::make('employeeFunction.name')->label('Funktion')->searchable()->sortable(),
                TextColumn::make('field_name')->label('Feldname')->searchable()->sortable(),
                TextColumn::make('requirement_level')->label('Pflichtgrad')->badge()
                    ->color(fn ($state) => match ($state) {
                        'required' => 'danger',
                        'optional' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('display_order')->label('Reihenfolge')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(EmployeeFieldRequirement::class)
                    ->form($this->resourceForm(EmployeeFieldRequirementResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(EmployeeFieldRequirementResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('display_order');
    }
}
