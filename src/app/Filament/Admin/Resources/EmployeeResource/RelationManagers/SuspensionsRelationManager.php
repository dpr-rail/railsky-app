<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class SuspensionsRelationManager extends RelationManager
{
    protected static string $relationship = 'suspensions';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.suspensions', app()->getLocale(), 'Suspensions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('suspensionReason.name')
            ->columns([
                Tables\Columns\TextColumn::make('suspensionReason.name')
                    ->label(Translation::getTranslation('railsky.labels.suspension_reason', app()->getLocale(), 'Suspension Reason')),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(Translation::getTranslation('railsky.labels.start_date', app()->getLocale(), 'Start Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(Translation::getTranslation('railsky.labels.end_date', app()->getLocale(), 'End Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', app()->getLocale(), 'Status')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('suspensionReason'));
    }
}
