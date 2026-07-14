<?php

namespace App\Livewire\Settings;

use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ereignistypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = \App\Models\EventType::class;

        return $table
            ->query(\App\Models\EventType::query())
            ->modelLabel('Ereignistyp')
            ->pluralModelLabel('Ereignistypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name_de')->label('Name')->searchable()->sortable(),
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
            TextInput::make('name')->label('Name (EN)')->required()->maxLength(255),
            TextInput::make('name_de')->label('Name (DE)')->maxLength(255),
        ];
    }
}
