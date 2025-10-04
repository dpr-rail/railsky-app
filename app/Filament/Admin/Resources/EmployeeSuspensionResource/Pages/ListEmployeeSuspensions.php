<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeSuspensions extends ListRecords
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}