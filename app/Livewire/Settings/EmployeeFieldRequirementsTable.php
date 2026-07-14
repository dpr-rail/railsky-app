<?php

namespace App\Livewire\Settings;

use App\Models\EmployeeFieldRequirement;
use App\Models\EmployeeFunction;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('display_order');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('employee_function_id')
                ->label('Funktion')
                ->options(EmployeeFunction::pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('field_name')->label('Feldname')->required()->maxLength(100),
            Select::make('requirement_level')
                ->label('Pflichtgrad')
                ->options([
                    'required' => 'Pflichtfeld',
                    'optional' => 'Optional',
                    'hidden' => 'Ausgeblendet',
                ])
                ->required(),
            TextInput::make('display_order')->label('Anzeigereihenfolge')->numeric()->default(0),
            TextInput::make('description')->label('Beschreibung')->maxLength(255),
        ];
    }
}
