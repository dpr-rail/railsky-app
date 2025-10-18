<?php

namespace App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;

use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeActionPlan extends ViewRecord
{
    protected static string $resource = EmployeeActionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the tasks relationship
        $this->record->load('tasks');

        return $data;
    }
}
