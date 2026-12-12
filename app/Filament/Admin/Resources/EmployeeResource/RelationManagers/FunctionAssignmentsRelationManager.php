<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class FunctionAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'employeeFunctionAssignments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.functions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('employeeFunction.name')
            ->columns([
                Tables\Columns\TextColumn::make('employeeFunction.name')
                    ->label(t('railsky.labels.function')),
                Tables\Columns\TextColumn::make('assigned_at')
                    ->label(t('railsky.labels.assigned_date'))
                    ->date(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.labels.active')),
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
            ->modifyQueryUsing(fn ($query) => $query->with('employeeFunction'));
    }
}
