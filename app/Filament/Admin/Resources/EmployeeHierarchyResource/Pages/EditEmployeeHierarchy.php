<?php

namespace App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;

use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeHierarchy extends EditRecord
{
    protected static string $resource = EmployeeHierarchyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
