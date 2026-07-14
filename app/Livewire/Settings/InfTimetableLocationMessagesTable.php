<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfTimetableLocationMessage;
use App\Models\InfZuglaufmeldungType;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('element_id')
                ->label('Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('zuglaufmeldung_type_id')
                ->label('Zugmeldungstyp')
                ->options(InfZuglaufmeldungType::pluck('label', 'id'))
                ->searchable()
                ->required(),
            Select::make('direction')
                ->label('Richtung')
                ->options(['ascending' => 'Aufsteigend', 'descending' => 'Absteigend', 'both' => 'Beide']),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            TextInput::make('sort_order')->label('Sortierung')->numeric()->default(0),
        ];
    }
}
