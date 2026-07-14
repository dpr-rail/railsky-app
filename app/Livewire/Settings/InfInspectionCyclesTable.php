<?php

namespace App\Livewire\Settings;

use App\Models\InfInspectionCycle;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfInspectionCyclesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Prüfzyklen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfInspectionCycle::query())
            ->modelLabel('Prüfzyklus')
            ->pluralModelLabel('Prüfzyklen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfInspectionCycle::class)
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
        ];
    }
}
