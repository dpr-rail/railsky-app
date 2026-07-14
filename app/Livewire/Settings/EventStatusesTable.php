<?php

namespace App\Livewire\Settings;

use App\Models\EventStatus;
use Filament\Actions;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            ColorPicker::make('color')->label('Farbe'),
        ];
    }
}
