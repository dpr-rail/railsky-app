<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SuspensionsRelationManager extends RelationManager
{
    protected static string $relationship = 'suspensions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.suspensions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('suspensionReason.name')
            ->columns([
                Tables\Columns\TextColumn::make('suspensionReason.name')
                    ->label(t('railsky.labels.suspension_reason')),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(t('railsky.labels.start_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(t('railsky.labels.end_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(t('railsky.labels.status')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('suspensionReason'));
    }
}
