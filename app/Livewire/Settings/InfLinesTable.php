<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfLineResource;
use App\Models\InfLine;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfLinesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Strecken (Linien)';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfLine::query())
            ->modelLabel('Strecke')
            ->pluralModelLabel('Strecken')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('line_category')->label('Kategorie')->sortable(),
                TextColumn::make('infrastructure_manager')->label('Infrastrukturbetreiber'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfLine::class)
                    ->form($this->resourceForm(InfLineResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfLineResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
