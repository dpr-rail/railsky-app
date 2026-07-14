<?php

namespace App\Livewire\Settings;

use App\Models\InfDefectSeverityType;
use Filament\Actions;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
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
            TextInput::make('label')->label('Bezeichnung')->required()->maxLength(255),
            ColorPicker::make('color')->label('Farbe'),
        ];
    }
}
