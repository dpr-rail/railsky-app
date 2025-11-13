<?php

namespace App\Filament\Admin\Resources\ActionPlanTaskTypeResource\Pages;

use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListActionPlanTaskTypes extends ListRecords
{
    protected static string $resource = ActionPlanTaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
