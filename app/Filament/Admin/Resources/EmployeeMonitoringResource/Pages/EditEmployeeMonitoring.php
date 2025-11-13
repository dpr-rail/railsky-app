<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeMonitoring extends EditRecord
{
    protected static string $resource = EmployeeMonitoringResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
