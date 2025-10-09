<?php

namespace App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;

use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeActionPlans extends ListRecords
{
    protected static string $resource = EmployeeActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
