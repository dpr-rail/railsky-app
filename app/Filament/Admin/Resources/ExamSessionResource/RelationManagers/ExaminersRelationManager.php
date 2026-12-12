<?php

namespace App\Filament\Admin\Resources\ExamSessionResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Lists the examiners assigned to an exam session (lead / co-examiners).
 */
class ExaminersRelationManager extends RelationManager
{
    protected static string $relationship = 'examiners';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.training.labels.examiners');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with('examiner'))
            ->columns([
                Tables\Columns\TextColumn::make('examiner.last_name')
                    ->label(t('railsky.labels.employee'))
                    ->formatStateUsing(fn ($record) => trim(($record->examiner?->first_name ?? '').' '.($record->examiner?->last_name ?? '')))
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->label(t('railsky.labels.role'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state ? Str::headline($state) : null),
                Tables\Columns\IconColumn::make('has_conflict')
                    ->label(t('railsky.labels.conflicts'))
                    ->boolean(),
            ]);
    }
}
