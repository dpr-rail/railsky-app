<?php

namespace App\Filament\Admin\Resources\EmployeeFieldRequirementResource\Pages;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeFieldRequirement extends EditRecord
{
    protected static string $resource = EmployeeFieldRequirementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
