<?php

namespace App\Livewire\Settings;

use App\Models\InfElementType;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfElementTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Infrastruktur-Elementtypen';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfElementType::query()->whereNull('parent_id'))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name_de')->label('Name (DE)')->searchable()->sortable(),
                TextColumn::make('name_en')->label('Name (EN)')->searchable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(InfElementType::class)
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
            TextInput::make('name_de')->label('Name (DE)')->required()->maxLength(255),
            TextInput::make('name_en')->label('Name (EN)')->maxLength(255),
        ];
    }
}
