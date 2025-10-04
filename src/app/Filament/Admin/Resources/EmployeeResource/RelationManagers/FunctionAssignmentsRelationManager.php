<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class FunctionAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'employeeFunctionAssignments';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.functions', app()->getLocale(), 'Functions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('employeeFunction.name')
            ->columns([
                Tables\Columns\TextColumn::make('employeeFunction.name')
                    ->label(Translation::getTranslation('railsky.labels.function', app()->getLocale(), 'Function')),
                Tables\Columns\TextColumn::make('assigned_at')
                    ->label(Translation::getTranslation('railsky.labels.assigned_date', app()->getLocale(), 'Assigned Date'))
                    ->date(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(Translation::getTranslation('railsky.labels.active', app()->getLocale(), 'Active')),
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
            ->modifyQueryUsing(fn ($query) => $query->with('employeeFunction'));
    }
}