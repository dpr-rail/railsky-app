<?php

namespace App\Livewire\Settings;

use App\Models\TrainingFeedbackForm;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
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
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('form_type')->label('Typ')->maxLength(50),
        ];
    }
}
