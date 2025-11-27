<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AdditionalCertificatesRelationManager extends RelationManager
{
    protected static string $relationship = 'additionalCertificates';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.additional_certificates', app()->getLocale(), 'Additional Certificates');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('certificate_name')
            ->columns([
                Tables\Columns\TextColumn::make('certificate_name')
                    ->label(Translation::getTranslation('railsky.labels.certificate_name', app()->getLocale(), 'Certificate Name')),
                Tables\Columns\TextColumn::make('issued_date')
                    ->label(Translation::getTranslation('railsky.labels.issued_date', app()->getLocale(), 'Issued Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(Translation::getTranslation('railsky.labels.expiry_date', app()->getLocale(), 'Expiry Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('issuing_organization')
                    ->label(Translation::getTranslation('railsky.labels.issuing_organization', app()->getLocale(), 'Issuing Organization')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ]);
    }
}
