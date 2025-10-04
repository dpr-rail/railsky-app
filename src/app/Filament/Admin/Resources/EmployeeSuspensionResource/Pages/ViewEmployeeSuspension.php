<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeSuspension extends ViewRecord
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}