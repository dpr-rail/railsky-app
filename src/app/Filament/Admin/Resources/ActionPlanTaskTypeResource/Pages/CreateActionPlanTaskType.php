<?php

namespace App\Filament\Admin\Resources\ActionPlanTaskTypeResource\Pages;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateActionPlanTaskType extends CreateRecord
{
    protected static string $resource = ActionPlanTaskTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}