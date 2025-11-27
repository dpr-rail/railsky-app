<?php

namespace App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Pages;

use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\FunctionMonitoringEventTypePermissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFunctionMonitoringEventTypePermission extends EditRecord
{
    protected static string $resource = FunctionMonitoringEventTypePermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
