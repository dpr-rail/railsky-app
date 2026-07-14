<?php

namespace App\Livewire\Settings;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfTravelTime;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfTravelTimesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrzeiten';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTravelTime::query()->with(['line', 'fromElement']))
            ->modelLabel('Fahrzeit')
            ->pluralModelLabel('Fahrzeiten')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('fromElement.name')->label('Von')->searchable(),
                TextColumn::make('travel_time_minutes')->label('Fahrzeit (Min.)')->sortable(),
                TextColumn::make('travel_time_freight_minutes')->label('Güterverkehr (Min.)')->sortable(),
                TextColumn::make('valid_from')->label('Gültig ab')->date('d.m.Y')->sortable(),
                TextColumn::make('valid_to')->label('Gültig bis')->date('d.m.Y'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfTravelTime::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('valid_from', 'desc');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('line_id')
                ->label('Strecke')
                ->options(InfLine::pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('from_element_id')
                ->label('Von Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('to_element_id')
                ->label('Bis Betriebsstelle')
                ->options(InfElement::whereNotNull('name')->where('name', '<>', '')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('travel_time_minutes')->label('Fahrzeit Personenverkehr (Min.)')->numeric()->required(),
            TextInput::make('travel_time_freight_minutes')->label('Fahrzeit Güterverkehr (Min.)')->numeric(),
            DatePicker::make('valid_from')->label('Gültig ab')->displayFormat('d.m.Y'),
            DatePicker::make('valid_to')->label('Gültig bis')->displayFormat('d.m.Y'),
        ];
    }
}
