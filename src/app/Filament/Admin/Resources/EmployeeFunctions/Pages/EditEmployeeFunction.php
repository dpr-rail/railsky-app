<?php

namespace App\Filament\Admin\Resources\EmployeeFunctions\Pages;

use App\Filament\Admin\Resources\EmployeeFunctions\EmployeeFunctionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeFunction extends EditRecord
{
    protected static string $resource = EmployeeFunctionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
