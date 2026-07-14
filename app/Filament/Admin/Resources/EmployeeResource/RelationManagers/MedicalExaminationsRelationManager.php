<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MedicalExaminationsRelationManager extends RelationManager
{
    protected static string $relationship = 'medicalExaminations';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.medical_examinations');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('medicalExaminationType.name')
            ->columns([
                Tables\Columns\TextColumn::make('medicalExaminationType.name')
                    ->label(__('railsky.labels.examination_type')),
                Tables\Columns\TextColumn::make('examination_date')
                    ->label(__('railsky.labels.examination_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('next_examination_date')
                    ->label(__('railsky.labels.next_examination_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('result')
                    ->label(__('railsky.labels.result')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('medicalExaminationType'));
    }
}
