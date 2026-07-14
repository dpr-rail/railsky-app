<?php

namespace App\Livewire\Settings;

use App\Models\MonitoringEventType;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringEventTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Überwachungsereignistypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MonitoringEventType::query())
            ->modelLabel('Überwachungsereignistyp')
            ->pluralModelLabel('Überwachungsereignistypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(MonitoringEventType::class)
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
