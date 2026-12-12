<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\EventTypeResource;
use App\Models\EventType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Ereignistypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = EventType::class;

        return $table
            ->query(EventType::query())
            ->modelLabel('Ereignistyp')
            ->pluralModelLabel('Ereignistypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name_de')->label('Name')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(EventTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(EventTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
