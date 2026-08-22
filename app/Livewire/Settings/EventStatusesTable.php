<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\EventStatusResource;
use App\Models\EventStatus;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventStatusesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ereignisstatus';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(EventStatus::query())
            ->modelLabel('Ereignisstatus')
            ->pluralModelLabel('Ereignisstatus')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('color')->label('Farbe'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(EventStatus::class)
                    ->form($this->resourceForm(EventStatusResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(EventStatusResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
