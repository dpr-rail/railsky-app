<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfTimetablePriceResource;
use App\Models\InfTimetablePrice;
use Filament\Actions;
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
                    ->form($this->resourceForm(InfTimetablePriceResource::class, 'settingsForm')),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfTimetablePriceResource::class, 'settingsForm')),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('valid_from', 'desc');
    }
}
