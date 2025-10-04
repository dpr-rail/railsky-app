<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOperatingUnit extends CreateRecord
{
    protected static string $resource = OperatingUnitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return $data;
    }
}