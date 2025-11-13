<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeFunctionAssignment extends ViewRecord
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
