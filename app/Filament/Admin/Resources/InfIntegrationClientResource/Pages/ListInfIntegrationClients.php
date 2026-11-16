<?php

namespace App\Filament\Admin\Resources\InfIntegrationClientResource\Pages;

use App\Filament\Admin\Resources\InfIntegrationClientResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfIntegrationClients extends ListRecords
{
    protected static string $resource = InfIntegrationClientResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
