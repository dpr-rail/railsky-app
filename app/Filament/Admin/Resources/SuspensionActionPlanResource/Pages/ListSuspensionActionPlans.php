<?php

namespace App\Filament\Admin\Resources\SuspensionActionPlanResource\Pages;

use App\Filament\Admin\Resources\SuspensionActionPlanResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListSuspensionActionPlans extends ListRecords
{
    protected static string $resource = SuspensionActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}