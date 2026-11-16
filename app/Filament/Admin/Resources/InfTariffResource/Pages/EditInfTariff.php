<?php

namespace App\Filament\Admin\Resources\InfTariffResource\Pages;

use App\Filament\Admin\Resources\InfTariffResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTariff extends EditRecord
{
    protected static string $resource = InfTariffResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
