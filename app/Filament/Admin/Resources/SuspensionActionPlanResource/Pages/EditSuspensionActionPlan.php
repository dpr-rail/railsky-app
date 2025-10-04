<?php

namespace App\Filament\Admin\Resources\SuspensionActionPlanResource\Pages;

use App\Filament\Admin\Resources\SuspensionActionPlanResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;

class EditSuspensionActionPlan extends EditRecord
{
    protected static string $resource = SuspensionActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}