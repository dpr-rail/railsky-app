<?php

namespace App\Filament\Admin\Resources\LanguageSkillResource\Pages;

use App\Filament\Admin\Resources\LanguageSkillResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLanguageSkill extends EditRecord
{
    protected static string $resource = LanguageSkillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
