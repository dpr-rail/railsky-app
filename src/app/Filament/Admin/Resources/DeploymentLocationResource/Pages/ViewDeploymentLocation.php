<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\Pages;

use App\Filament\Admin\Resources\DeploymentLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDeploymentLocation extends ViewRecord
{
    protected static string $resource = DeploymentLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
