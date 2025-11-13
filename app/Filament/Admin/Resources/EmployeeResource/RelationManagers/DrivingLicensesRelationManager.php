<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DrivingLicensesRelationManager extends RelationManager
{
    protected static string $relationship = 'drivingLicenses';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.driving_licenses', app()->getLocale(), 'Driving Licenses');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('license_class')
            ->columns([
                Tables\Columns\TextColumn::make('license_class')
                    ->label(Translation::getTranslation('railsky.labels.license_class', app()->getLocale(), 'License Class')),
                Tables\Columns\TextColumn::make('issued_date')
                    ->label(Translation::getTranslation('railsky.labels.issued_date', app()->getLocale(), 'Issued Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(Translation::getTranslation('railsky.labels.expiry_date', app()->getLocale(), 'Expiry Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('issuing_authority')
                    ->label(Translation::getTranslation('railsky.labels.issuing_authority', app()->getLocale(), 'Issuing Authority')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ]);
    }
}
