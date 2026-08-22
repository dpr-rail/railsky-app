<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfTimetableLocationMessageResource;
use App\Models\InfTimetableLocationMessage;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfTimetableLocationMessagesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrplan-Standortmeldungen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTimetableLocationMessage::query()->with(['element', 'zuglaufmeldungType']))
            ->modelLabel('Fahrplan-Standortmeldung')
            ->pluralModelLabel('Fahrplan-Standortmeldungen')
            ->columns([
                TextColumn::make('element.name')->label('Betriebsstelle')->searchable()->sortable(),
                TextColumn::make('zuglaufmeldungType.label')->label('Meldungstyp')->sortable(),
                TextColumn::make('direction')->label('Richtung')->badge(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
                TextColumn::make('sort_order')->label('Reihenfolge')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfTimetableLocationMessage::class)
                    ->form($this->resourceForm(InfTimetableLocationMessageResource::class, 'settingsForm')),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfTimetableLocationMessageResource::class, 'settingsForm')),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
