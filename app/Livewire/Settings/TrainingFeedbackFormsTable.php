<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\TrainingFeedbackFormResource;
use App\Models\TrainingFeedbackForm;
use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingFeedbackFormsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Feedback-Formulare';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(TrainingFeedbackForm::query())
            ->modelLabel('Feedback-Formular')
            ->pluralModelLabel('Feedback-Formulare')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('form_type')->label('Typ')->badge(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(TrainingFeedbackForm::class)
                    ->form($this->resourceForm(TrainingFeedbackFormResource::class)),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->resourceForm(TrainingFeedbackFormResource::class)),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }
}
