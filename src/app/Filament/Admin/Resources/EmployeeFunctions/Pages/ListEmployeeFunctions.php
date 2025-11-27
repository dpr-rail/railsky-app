<?php

namespace App\Filament\Admin\Resources\EmployeeFunctions\Pages;

use App\Filament\Admin\Resources\EmployeeFunctions\EmployeeFunctionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeFunctions extends ListRecords
{
    protected static string $resource = EmployeeFunctionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
