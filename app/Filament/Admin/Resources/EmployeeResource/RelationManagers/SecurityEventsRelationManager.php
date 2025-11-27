<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SecurityEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'securityEvents';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.events', app()->getLocale(), 'Events');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('eventType.name')
            ->columns([
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label(Translation::getTranslation('railsky.labels.event_type', app()->getLocale(), 'Event Type')),
                Tables\Columns\TextColumn::make('event_date')
                    ->label(Translation::getTranslation('railsky.labels.event_date', app()->getLocale(), 'Event Date'))
                    ->date(),
                Tables\Columns\TextColumn::make('description')
                    ->label(Translation::getTranslation('railsky.labels.description', app()->getLocale(), 'Description'))
                    ->limit(50),
                Tables\Columns\TextColumn::make('eventStatus.name')
                    ->label(Translation::getTranslation('railsky.labels.status', app()->getLocale(), 'Status')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['eventType', 'eventStatus']));
    }
}
