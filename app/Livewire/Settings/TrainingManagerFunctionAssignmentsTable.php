<?php

namespace App\Livewire\Settings;

use App\Models\EmployeeFunction;
use App\Models\TrainingManagerFunctionAssignment;
use App\Models\User;
use Filament\Actions;
use Filament\Forms\Components\Select;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('user_id')
                ->label('Ausbildungsmanager (Benutzer)')
                ->options(User::whereIn('user_type', ['tenant_admin', 'user'])->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('employee_function_id')
                ->label('Mitarbeiterfunktion')
                ->options(EmployeeFunction::pluck('name', 'id'))
                ->searchable()
                ->required(),
        ];
    }
}
