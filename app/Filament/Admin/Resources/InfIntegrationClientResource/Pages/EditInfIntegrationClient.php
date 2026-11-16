<?php

namespace App\Filament\Admin\Resources\InfIntegrationClientResource\Pages;

use App\Filament\Admin\Resources\InfIntegrationClientResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfIntegrationClient extends EditRecord
{
    protected static string $resource = InfIntegrationClientResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
