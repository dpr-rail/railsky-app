<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AdditionalCertificatesRelationManager extends RelationManager
{
    protected static string $relationship = 'additionalCertificates';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.additional_certificates');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('certificate_name')
            ->columns([
                Tables\Columns\TextColumn::make('certificate_name')
                    ->label(__('railsky.labels.certificate_name')),
                Tables\Columns\TextColumn::make('issued_date')
                    ->label(__('railsky.labels.issued_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(__('railsky.labels.expiry_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('issuing_organization')
                    ->label(__('railsky.labels.issuing_organization')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ]);
    }
}
