<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeMonitorings extends ListRecords
{
    protected static string $resource = EmployeeMonitoringResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}