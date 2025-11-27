<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeFunctionAssignment extends EditRecord
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
