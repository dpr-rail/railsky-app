<?php

namespace App\Filament\Admin\Resources\DrivingLicenseResource\Pages;

use App\Filament\Admin\Resources\DrivingLicenseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDrivingLicense extends EditRecord
{
    protected static string $resource = DrivingLicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
