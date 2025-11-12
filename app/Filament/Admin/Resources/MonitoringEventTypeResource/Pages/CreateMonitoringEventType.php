<?php

namespace App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonitoringEventType extends CreateRecord
{
    protected static string $resource = MonitoringEventTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = current_tenant_id();

        return $data;
    }
}
