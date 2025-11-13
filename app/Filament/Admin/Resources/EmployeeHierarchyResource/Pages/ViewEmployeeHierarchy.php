<?php

namespace App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;

use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeHierarchy extends ViewRecord
{
    protected static string $resource = EmployeeHierarchyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
