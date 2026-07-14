<?php

namespace App\Livewire\Settings;

use App\Models\InfStopType;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('code')->label('Code')->required()->maxLength(50),
            TextInput::make('label_de')->label('Bezeichnung (DE)')->required()->maxLength(255),
            TextInput::make('label_en')->label('Bezeichnung (EN)')->maxLength(255),
        ];
    }
}
