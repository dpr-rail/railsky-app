<?php

namespace App\Filament\SuperAdmin\Resources\TranslationResource\Pages;

use App\Filament\SuperAdmin\Resources\TranslationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTranslation extends CreateRecord
{
    protected static string $resource = TranslationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
