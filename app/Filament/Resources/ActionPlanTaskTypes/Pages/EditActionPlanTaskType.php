<?php

namespace App\Filament\Resources\ActionPlanTaskTypes\Pages;

use App\Filament\Resources\ActionPlanTaskTypes\ActionPlanTaskTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditActionPlanTaskType extends EditRecord
{
    protected static string $resource = ActionPlanTaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
