<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\ExamTypeResource;
use App\Models\ExamType;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Prüfungstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = ExamType::class;

        return $table
            ->query(ExamType::query())
            ->modelLabel('Prüfungstyp')
            ->pluralModelLabel('Prüfungstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(ExamTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(ExamTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
