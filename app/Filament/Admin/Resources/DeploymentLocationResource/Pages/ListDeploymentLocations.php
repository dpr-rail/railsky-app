<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\Pages;

use App\Filament\Admin\Resources\DeploymentLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeploymentLocations extends ListRecords
{
    protected static string $resource = DeploymentLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
