<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DrivingLicensesRelationManager extends RelationManager
{
    protected static string $relationship = 'drivingLicenses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.driving_licenses');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('license_class')
            ->columns([
                Tables\Columns\TextColumn::make('license_class')
                    ->label(t('railsky.labels.license_class')),
                Tables\Columns\TextColumn::make('issued_date')
                    ->label(t('railsky.labels.issued_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(t('railsky.labels.expiry_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('issuing_authority')
                    ->label(t('railsky.labels.issuing_authority')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ]);
    }
}
