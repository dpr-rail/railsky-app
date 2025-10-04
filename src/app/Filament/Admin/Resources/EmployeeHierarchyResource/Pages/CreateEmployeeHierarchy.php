<?php

namespace App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;

use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeHierarchy extends CreateRecord
{
    protected static string $resource = EmployeeHierarchyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}