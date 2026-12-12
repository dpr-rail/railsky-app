<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use App\Models\MedicalExaminationType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MedicalExaminationTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Medizinische Untersuchungstypen';
    }

    public function table(Table $table): Table
    {
        $modelClass = MedicalExaminationType::class;

        return $table
            ->query(MedicalExaminationType::query())
            ->modelLabel('Medizinischer Untersuchungstyp')
            ->pluralModelLabel('Medizinische Untersuchungstypen')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('validity_months')->label('Gültigkeit (Monate)')->sortable(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model($modelClass)
                    ->form($this->resourceForm(MedicalExaminationTypeResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(MedicalExaminationTypeResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('code');
    }
}
