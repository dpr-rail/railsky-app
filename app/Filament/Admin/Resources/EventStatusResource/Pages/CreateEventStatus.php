<?php

namespace App\Filament\Admin\Resources\EventStatusResource\Pages;

use App\Filament\Admin\Resources\EventStatusResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEventStatus extends CreateRecord
{
    protected static string $resource = EventStatusResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}