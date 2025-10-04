<?php

namespace App\Filament\Admin\Resources\SuspensionActionPlanResource\Pages;

use App\Filament\Admin\Resources\SuspensionActionPlanResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;

class ViewSuspensionActionPlan extends ViewRecord
{
    protected static string $resource = SuspensionActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}