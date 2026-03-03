<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;

use App\Filament\Admin\Resources\ZlbConfigurationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewZlbConfiguration extends ViewRecord
{
    protected static string $resource = ZlbConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
