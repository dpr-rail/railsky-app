<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfRailwayOperatorResource;
use App\Models\InfRailwayOperator;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfRailwayOperatorsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Eisenbahnbetreiber';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfRailwayOperator::query())
            ->modelLabel('Eisenbahnbetreiber')
            ->pluralModelLabel('Eisenbahnbetreiber')
            ->columns([
                TextColumn::make('short_code')->label('Kürzel')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('email')->label('E-Mail'),
                TextColumn::make('phone')->label('Telefon'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfRailwayOperator::class)
                    ->form($this->resourceForm(InfRailwayOperatorResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfRailwayOperatorResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }
}
