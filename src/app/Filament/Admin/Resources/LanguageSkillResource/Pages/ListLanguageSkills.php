<?php

namespace App\Filament\Admin\Resources\LanguageSkillResource\Pages;

use App\Filament\Admin\Resources\LanguageSkillResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLanguageSkills extends ListRecords
{
    protected static string $resource = LanguageSkillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}