<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\OperationalDivisionResource;
use App\Models\OperationalDivision;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OperationalDivisionsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return __('railsky.resources.operational_division.navigation_label') ?: 'Betriebsteile';
    }

    public function getSectionDescription(): ?string
    {
        return 'Betriebsteile und organisatorische Einheiten des Mandanten.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OperationalDivision::query()->where('type', 'evu'))
            ->modelLabel('Betriebsteil')
            ->pluralModelLabel('Betriebsteile')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                IconColumn::make('is_primary')->label('Primär')->boolean(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(OperationalDivision::class)
                    ->form($this->resourceForm(OperationalDivisionResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(OperationalDivisionResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }
}
