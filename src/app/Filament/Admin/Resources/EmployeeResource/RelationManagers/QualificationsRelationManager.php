<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class QualificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'qualifications';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.qualifications', app()->getLocale(), 'Qualifications');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('qualificationType.name')
            ->columns([
                Tables\Columns\TextColumn::make('qualificationType.name')
                    ->label(Translation::getTranslation('railsky.labels.competency_type', app()->getLocale(), 'Competency Type')),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label(Translation::getTranslation('railsky.labels.issued_date', app()->getLocale(), 'Issued Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(Translation::getTranslation('railsky.labels.expiry_date', app()->getLocale(), 'Expiry Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', app()->getLocale(), 'Status')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Actions\CreateAction::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                // Actions\EditAction::make(),
                // Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                // Actions\BulkActionGroup::make([
                //     Actions\DeleteBulkAction::make(),
                // ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('qualificationType'));
    }
}