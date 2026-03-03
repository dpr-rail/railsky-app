<?php

namespace App\Filament\Admin\Resources\InfDefectSeverityTypeResource\Pages;

use App\Filament\Admin\Resources\InfDefectSeverityTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfDefectSeverityType extends EditRecord
{
    protected static string $resource = InfDefectSeverityTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
