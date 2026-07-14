<?php

namespace App\Livewire\Settings;

use App\Models\MonitoringEvent;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MonitoringEventsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Überwachungsereignisse';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MonitoringEvent::query())
            ->modelLabel('Überwachungsereignis')
            ->pluralModelLabel('Überwachungsereignisse')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('monitoringCycle.name')->label('Zyklus')->sortable(),
                IconColumn::make('is_mandatory')->label('Pflicht')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(MonitoringEvent::class)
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
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('description')->label('Beschreibung')->maxLength(500),
        ];
    }
}
