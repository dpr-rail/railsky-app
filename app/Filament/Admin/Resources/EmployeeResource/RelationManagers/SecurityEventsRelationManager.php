<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SecurityEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'securityEvents';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.events');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('eventType.name')
            ->columns([
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label(__('railsky.labels.event_type')),
                Tables\Columns\TextColumn::make('event_date')
                    ->label(__('railsky.labels.event_date'))
                    ->date(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('railsky.labels.description'))
                    ->limit(50),
                Tables\Columns\TextColumn::make('eventStatus.name')
                    ->label(__('railsky.labels.status')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['eventType', 'eventStatus']));
    }
}
