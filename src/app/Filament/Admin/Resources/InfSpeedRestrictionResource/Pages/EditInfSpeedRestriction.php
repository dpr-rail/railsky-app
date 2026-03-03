<?php

namespace App\Filament\Admin\Resources\InfSpeedRestrictionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfSpeedRestriction extends EditRecord
{
    protected static string $resource = InfSpeedRestrictionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
