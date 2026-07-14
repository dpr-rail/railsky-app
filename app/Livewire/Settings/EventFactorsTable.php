<?php

namespace App\Livewire\Settings;

use App\Models\EventFactor;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventFactorsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ereignisfaktoren';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(EventFactor::query())
            ->modelLabel('Ereignisfaktor')
            ->pluralModelLabel('Ereignisfaktoren')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('type')->label('Typ')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(EventFactor::class)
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
            TextInput::make('type')->label('Typ')->maxLength(50),
        ];
    }
}
