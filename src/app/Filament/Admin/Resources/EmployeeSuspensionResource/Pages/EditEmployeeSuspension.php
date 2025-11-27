<?php

namespace App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;

use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeSuspension extends EditRecord
{
    protected static string $resource = EmployeeSuspensionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the actionPlan relationship with tasks
        $this->record->load(['actionPlan.tasks']);

        // Manually load actionPlanTasks into the form data
        if ($this->record->actionPlan && $this->record->actionPlan->tasks) {
            $data['actionPlanTasks'] = $this->record->actionPlan->tasks()
                ->orderBy('sort_order')
                ->get()
                ->toArray();
        } else {
            $data['actionPlanTasks'] = [];
        }

        return $data;
    }
}
