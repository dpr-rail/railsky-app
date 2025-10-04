<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeSuspension extends CreateRecord
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        $data['created_by'] = auth()->user()->id;

        return $data;
    }
}