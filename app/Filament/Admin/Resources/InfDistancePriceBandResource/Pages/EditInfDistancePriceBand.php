<?php

namespace App\Filament\Admin\Resources\InfDistancePriceBandResource\Pages;

use App\Filament\Admin\Resources\InfDistancePriceBandResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfDistancePriceBand extends EditRecord
{
    protected static string $resource = InfDistancePriceBandResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
