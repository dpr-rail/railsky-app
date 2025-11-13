<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeFunction extends ViewRecord
{
    protected static string $resource = EmployeeFunctionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
