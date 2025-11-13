<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOperatingUnit extends EditRecord
{
    protected static string $resource = OperatingUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
