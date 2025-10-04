<?php

namespace App\Filament\Admin\Resources\SeverityLevelResource\Pages;

use App\Filament\Admin\Resources\SeverityLevelResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeverityLevel extends CreateRecord
{
    protected static string $resource = SeverityLevelResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}