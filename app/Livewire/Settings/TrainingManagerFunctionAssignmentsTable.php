<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource;
use App\Models\TrainingManagerFunctionAssignment;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingManagerFunctionAssignmentsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ausbildungsmanager-Zuordnungen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(TrainingManagerFunctionAssignment::query()->with(['user', 'employeeFunction']))
            ->modelLabel('Ausbildungsmanager-Zuordnung')
            ->pluralModelLabel('Ausbildungsmanager-Zuordnungen')
            ->columns([
                TextColumn::make('user.name')->label('Ausbildungsmanager')->searchable()->sortable(),
                TextColumn::make('employeeFunction.name')->label('Mitarbeiterfunktion')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(TrainingManagerFunctionAssignment::class)
                    ->form($this->resourceForm(TrainingManagerFunctionAssignmentResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(TrainingManagerFunctionAssignmentResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('id');
    }
}
