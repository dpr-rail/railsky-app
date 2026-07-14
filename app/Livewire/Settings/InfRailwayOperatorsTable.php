<?php

namespace App\Livewire\Settings;

use App\Models\InfRailwayOperator;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfRailwayOperatorsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Eisenbahnbetreiber';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfRailwayOperator::query())
            ->modelLabel('Eisenbahnbetreiber')
            ->pluralModelLabel('Eisenbahnbetreiber')
            ->columns([
                TextColumn::make('short_code')->label('Kürzel')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('email')->label('E-Mail'),
                TextColumn::make('phone')->label('Telefon'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfRailwayOperator::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('short_code')->label('Kürzel')->required()->maxLength(20),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('contact_person')->label('Ansprechpartner')->maxLength(255),
            TextInput::make('email')->label('E-Mail')->email()->maxLength(255),
            TextInput::make('phone')->label('Telefon')->maxLength(50),
        ];
    }
}
