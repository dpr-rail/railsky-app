<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeSuspension extends EditRecord
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}