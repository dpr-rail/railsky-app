<?php

namespace App\Livewire\Settings;

use App\Models\ExamAssessmentForm;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamAssessmentsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Bewertungsformulare';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ExamAssessmentForm::query())
            ->modelLabel('Bewertungsformular')
            ->pluralModelLabel('Bewertungsformulare')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('examType.name')->label('Prüfungstyp')->sortable(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(ExamAssessmentForm::class)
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
            TextInput::make('description')->label('Beschreibung')->maxLength(500),
            Toggle::make('requires_all_examiners_approval')->label('Alle Prüfer müssen bestätigen'),
            Toggle::make('requires_manager_approval')->label('Manager-Bestätigung erforderlich'),
            Toggle::make('is_active')->label('Aktiv')->default(true),
        ];
    }
}
