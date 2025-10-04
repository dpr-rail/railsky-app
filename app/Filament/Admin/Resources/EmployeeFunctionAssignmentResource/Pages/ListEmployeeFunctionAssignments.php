<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeFunctionAssignments extends ListRecords
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}