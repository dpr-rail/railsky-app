<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SuspensionsRelationManager extends RelationManager
{
    protected static string $relationship = 'suspensions';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.suspensions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('suspensionReason.name')
            ->columns([
                Tables\Columns\TextColumn::make('suspensionReason.name')
                    ->label(__('railsky.labels.suspension_reason')),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('railsky.labels.start_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('railsky.labels.end_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.labels.status')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('suspensionReason'));
    }
}
