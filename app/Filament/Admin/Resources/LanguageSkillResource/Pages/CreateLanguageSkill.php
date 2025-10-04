<?php

namespace App\Filament\Admin\Resources\LanguageSkillResource\Pages;

use App\Filament\Admin\Resources\LanguageSkillResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLanguageSkill extends CreateRecord
{
    protected static string $resource = LanguageSkillResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}