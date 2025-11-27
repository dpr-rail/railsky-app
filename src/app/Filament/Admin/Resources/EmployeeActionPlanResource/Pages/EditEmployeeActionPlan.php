<?php

namespace App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;

use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeActionPlan extends EditRecord
{
    protected static string $resource = EmployeeActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
            Actions\ForceDeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the tasks relationship
        $this->record->load('tasks');

        return $data;
    }
}
