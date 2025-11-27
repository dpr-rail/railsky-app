<?php

namespace App\Filament\Admin\Resources\EmployeeFieldRequirementResource\Pages;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeFieldRequirement extends CreateRecord
{
    protected static string $resource = EmployeeFieldRequirementResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
