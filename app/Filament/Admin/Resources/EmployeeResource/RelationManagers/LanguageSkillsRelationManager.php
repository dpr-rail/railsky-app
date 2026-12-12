<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LanguageSkillsRelationManager extends RelationManager
{
    protected static string $relationship = 'languageSkills';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.tabs.employee.language_skills');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('language')
            ->columns([
                Tables\Columns\TextColumn::make('language')
                    ->label(t('railsky.labels.language')),
                Tables\Columns\TextColumn::make('speaking_level')
                    ->label(t('railsky.labels.speaking_level')),
                Tables\Columns\TextColumn::make('writing_level')
                    ->label(t('railsky.labels.writing_level')),
                Tables\Columns\TextColumn::make('reading_level')
                    ->label(t('railsky.labels.reading_level')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
            ]);
    }
}
