<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeFunction extends EditRecord
{
    protected static string $resource = EmployeeFunctionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
