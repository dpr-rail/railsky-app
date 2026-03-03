<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;

use App\Filament\Admin\Resources\ZlbConfigurationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateZlbConfiguration extends CreateRecord
{
    protected static string $resource = ZlbConfigurationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = tenancy()->tenant->id;

        return $data;
    }
}
