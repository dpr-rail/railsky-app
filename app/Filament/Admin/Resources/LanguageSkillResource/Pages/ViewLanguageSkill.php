<?php

namespace App\Filament\Admin\Resources\LanguageSkillResource\Pages;

use App\Filament\Admin\Resources\LanguageSkillResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLanguageSkill extends ViewRecord
{
    protected static string $resource = LanguageSkillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
