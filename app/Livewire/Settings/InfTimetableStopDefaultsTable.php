<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfStopType;
use App\Models\InfTimetableStopDefault;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfTimetableStopDefaultsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrplan-Halte-Standardwerte';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTimetableStopDefault::query()->with(['line', 'element', 'stopType']))
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('element.name')->label('Betriebsstelle')->searchable(),
                TextColumn::make('stopType.label_de')->label('Halttyp'),
                TextColumn::make('direction')->label('Richtung')->badge(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfTimetableStopDefault::class)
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
            Select::make('line_id')
                ->label('Strecke')
                ->options(InfLine::pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('element_id')
                ->label('Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('stop_type_id')
                ->label('Halttyp')
                ->options(InfStopType::whereNotNull('label_de')->pluck('label_de', 'id'))
                ->searchable(),
            Select::make('direction')
                ->label('Richtung')
                ->options(['ascending' => 'Aufsteigend', 'descending' => 'Absteigend', 'both' => 'Beide']),
            TextInput::make('default_platform')->label('Standardgleis')->maxLength(10),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            TextInput::make('sort_order')->label('Sortierung')->numeric()->default(0),
        ];
    }
}
