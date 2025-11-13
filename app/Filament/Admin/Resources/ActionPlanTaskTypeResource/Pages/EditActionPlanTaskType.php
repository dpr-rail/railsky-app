<?php

namespace App\Filament\Admin\Resources\ActionPlanTaskTypeResource\Pages;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditActionPlanTaskType extends EditRecord
{
    protected static string $resource = ActionPlanTaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
