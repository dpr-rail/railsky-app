<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;

use App\Filament\Admin\Resources\ZlbConfigurationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditZlbConfiguration extends EditRecord
{
    protected static string $resource = ZlbConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
