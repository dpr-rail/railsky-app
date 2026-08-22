<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfStopTypeResource;
use App\Models\InfStopType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfStopTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Haltestellentypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfStopType::query())
            ->modelLabel('Haltestellentyp')
            ->pluralModelLabel('Haltestellentypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('label_de')->label('Bezeichnung (DE)')->searchable()->sortable(),
                TextColumn::make('label_en')->label('Bezeichnung (EN)')->searchable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfStopType::class)
                    ->form($this->resourceForm(InfStopTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfStopTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
