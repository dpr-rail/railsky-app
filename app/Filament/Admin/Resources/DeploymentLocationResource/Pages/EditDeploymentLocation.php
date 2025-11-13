<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\Pages;

use App\Filament\Admin\Resources\DeploymentLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeploymentLocation extends EditRecord
{
    protected static string $resource = DeploymentLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
