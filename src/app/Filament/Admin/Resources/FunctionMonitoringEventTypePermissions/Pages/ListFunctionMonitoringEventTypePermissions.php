<?php

namespace App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Pages;

use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\FunctionMonitoringEventTypePermissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFunctionMonitoringEventTypePermissions extends ListRecords
{
    protected static string $resource = FunctionMonitoringEventTypePermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
