<?php

namespace App\Filament\Admin\Resources\SecurityEventResource\Pages;

use App\Filament\Admin\Resources\SecurityEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSecurityEvent extends CreateRecord
{
    protected static string $resource = SecurityEventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        $data['event_number'] = \App\Models\SecurityEvent::generateEventNumber();

        return $data;
    }
}