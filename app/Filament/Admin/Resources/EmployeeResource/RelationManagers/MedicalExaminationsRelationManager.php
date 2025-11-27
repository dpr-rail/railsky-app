<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MedicalExaminationsRelationManager extends RelationManager
{
    protected static string $relationship = 'medicalExaminations';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.medical_examinations', app()->getLocale(), 'Medical Examinations');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('medicalExaminationType.name')
            ->columns([
                Tables\Columns\TextColumn::make('medicalExaminationType.name')
                    ->label(Translation::getTranslation('railsky.labels.examination_type', app()->getLocale(), 'Examination Type')),
                Tables\Columns\TextColumn::make('examination_date')
                    ->label(Translation::getTranslation('railsky.labels.examination_date', app()->getLocale(), 'Examination Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('next_examination_date')
                    ->label(Translation::getTranslation('railsky.labels.next_examination_date', app()->getLocale(), 'Next Examination'))
                    ->date(),
                Tables\Columns\TextColumn::make('result')
                    ->label(Translation::getTranslation('railsky.labels.result', app()->getLocale(), 'Result')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('medicalExaminationType'));
    }
}
