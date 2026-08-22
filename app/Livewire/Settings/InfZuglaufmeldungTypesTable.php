<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource;
use App\Models\InfZuglaufmeldungType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfZuglaufmeldungTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Zugmeldungstypen (ZLB)';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfZuglaufmeldungType::query())
            ->modelLabel('Zugmeldungstyp')
            ->pluralModelLabel('Zugmeldungstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('label')->label('Bezeichnung')->searchable()->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfZuglaufmeldungType::class)
                    ->form($this->resourceForm(InfZuglaufmeldungTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(InfZuglaufmeldungTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
