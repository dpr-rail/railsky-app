<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOperatingUnit extends ViewRecord
{
    protected static string $resource = OperatingUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
