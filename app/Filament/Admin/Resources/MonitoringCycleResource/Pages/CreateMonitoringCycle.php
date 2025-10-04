<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Pages;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonitoringCycle extends CreateRecord
{
    protected static string $resource = MonitoringCycleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}