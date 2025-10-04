<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeFunctionAssignment extends CreateRecord
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return $data;
    }
}