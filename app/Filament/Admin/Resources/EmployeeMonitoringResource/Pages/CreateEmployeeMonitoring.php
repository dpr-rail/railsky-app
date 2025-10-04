<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeMonitoring extends CreateRecord
{
    protected static string $resource = EmployeeMonitoringResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}