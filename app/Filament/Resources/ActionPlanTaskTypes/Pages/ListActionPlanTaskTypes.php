<?php

namespace App\Filament\Resources\ActionPlanTaskTypes\Pages;

use App\Filament\Resources\ActionPlanTaskTypes\ActionPlanTaskTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListActionPlanTaskTypes extends ListRecords
{
    protected static string $resource = ActionPlanTaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
