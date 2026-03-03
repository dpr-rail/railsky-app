<?php

namespace App\Filament\Admin\Resources\InfDefectResource\Pages;

use App\Filament\Admin\Resources\InfDefectResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInfDefect extends CreateRecord
{
    protected static string $resource = InfDefectResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['reported_by_id'] = auth()->id();

        return $data;
    }
}
