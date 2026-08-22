<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfDefectSeverityTypeResource;
use App\Models\InfDefectSeverityType;
use Filament\Actions;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfDefectSeverityTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Mängelschweregradtypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfDefectSeverityType::query())
            ->modelLabel('Mängelschweregradtyp')
            ->pluralModelLabel('Mängelschweregradtypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('label')->label('Bezeichnung')->searchable()->sortable(),
                ColorColumn::make('color')->label('Farbe'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfDefectSeverityType::class)
                    ->form($this->resourceForm(InfDefectSeverityTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfDefectSeverityTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
