<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\EventFactorResource;
use App\Models\EventFactor;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventFactorsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ereignisfaktoren';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(EventFactor::query())
            ->modelLabel('Ereignisfaktor')
            ->pluralModelLabel('Ereignisfaktoren')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('type')->label('Typ')->badge(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(EventFactor::class)
                    ->form($this->resourceForm(EventFactorResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(EventFactorResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
