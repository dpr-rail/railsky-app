<?php

namespace App\Livewire\Settings;

use App\Models\InfZuglaufmeldungType;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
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
            TextInput::make('label')->label('Bezeichnung')->required()->maxLength(255),
        ];
    }
}
