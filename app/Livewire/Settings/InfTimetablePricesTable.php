<?php

namespace App\Livewire\Settings;

use App\Models\InfLine;
use App\Models\InfTimetablePrice;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfTimetablePricesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Fahrplan-Trassenpreise';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfTimetablePrice::query()->with('line'))
            ->modelLabel('Fahrplan-Trassenpreis')
            ->pluralModelLabel('Fahrplan-Trassenpreise')
            ->columns([
                TextColumn::make('line.code')->label('Strecke')->searchable()->sortable(),
                TextColumn::make('train_type')->label('Zugtyp')->badge(),
                TextColumn::make('price_per_km')->label('Preis/km (€)')->sortable(),
                TextColumn::make('valid_from')->label('Gültig ab')->date('d.m.Y')->sortable(),
                TextColumn::make('valid_to')->label('Gültig bis')->date('d.m.Y')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfTimetablePrice::class)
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
            TextInput::make('train_type')->label('Zugtyp')->required()->maxLength(50),
            TextInput::make('price_per_km')->label('Preis pro km (€)')->numeric()->required(),
            DatePicker::make('valid_from')->label('Gültig ab')->displayFormat('d.m.Y'),
            DatePicker::make('valid_to')->label('Gültig bis')->displayFormat('d.m.Y'),
        ];
    }
}
