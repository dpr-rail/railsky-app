<?php

namespace App\Filament\Admin\Resources\EmployeeResource\RelationManagers;

use App\Models\Translation;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class LanguageSkillsRelationManager extends RelationManager
{
    protected static string $relationship = 'languageSkills';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return Translation::getTranslation('railsky.tabs.employee.language_skills', app()->getLocale(), 'Language Skills');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('language')
            ->columns([
                Tables\Columns\TextColumn::make('language')
                    ->label(Translation::getTranslation('railsky.labels.language', app()->getLocale(), 'Language')),
                Tables\Columns\TextColumn::make('speaking_level')
                    ->label(Translation::getTranslation('railsky.labels.speaking_level', app()->getLocale(), 'Speaking Level')),
                Tables\Columns\TextColumn::make('writing_level')
                    ->label(Translation::getTranslation('railsky.labels.writing_level', app()->getLocale(), 'Writing Level')),
                Tables\Columns\TextColumn::make('reading_level')
                    ->label(Translation::getTranslation('railsky.labels.reading_level', app()->getLocale(), 'Reading Level')),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ]);
    }
}
