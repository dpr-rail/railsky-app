<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class QualificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'qualifications';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.qualifications');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('qualificationType.name')
            ->columns([
                Tables\Columns\TextColumn::make('qualificationType.name')
                    ->label(t('railsky.labels.competency_type')),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label(t('railsky.labels.issued_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(t('railsky.labels.expiry_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(t('railsky.labels.status')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Actions\CreateAction::make(),
            ])
            ->recordActions([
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
