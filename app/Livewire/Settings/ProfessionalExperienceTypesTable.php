<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource;
use App\Models\ProfessionalExperienceType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProfessionalExperienceTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Berufserfahrungstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = ProfessionalExperienceType::class;

        return $table
            ->query(ProfessionalExperienceType::query())
            ->modelLabel('Berufserfahrungstyp')
            ->pluralModelLabel('Berufserfahrungstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('sort_order')->label('Reihenfolge')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(ProfessionalExperienceTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(ProfessionalExperienceTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
