<?php

namespace App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Tables;

use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FunctionMonitoringEventTypePermissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employeeFunction.name')
                    ->label('Function')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('monitoringEventType.name')
                    ->label('Event Type')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('can_view')
                    ->label('View')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('can_execute')
                    ->label('Execute')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('can_plan')
                    ->label('Plan')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('can_plan_for_others')
                    ->label('Plan for Others')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_function_id')
                    ->label('Function')
                    ->relationship('employeeFunction', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('monitoring_event_type_id')
                    ->label('Event Type')
                    ->relationship('monitoringEventType', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('employeeFunction.name');
    }
}
