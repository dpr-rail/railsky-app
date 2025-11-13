<?php

namespace App\Filament\Admin\Resources\DrivingLicenseResource\Pages;

use App\Filament\Admin\Resources\DrivingLicenseResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDrivingLicense extends ViewRecord
{
    protected static string $resource = DrivingLicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
