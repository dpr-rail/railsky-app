<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeSuspension extends CreateRecord
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 'tenant_id' used to be set here too, but employee_suspensions has no such column
        // anymore (dropped in the open-source single-tenant pivot) — was already a silent no-op
        // since the model never had it in $fillable either.
        $data['created_by'] = auth()->user()->id;

        return $data;
    }
}
