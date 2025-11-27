<?php

namespace App\Filament\Admin\Resources\MonitoringEventResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMonitoringEvent extends EditRecord
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Set order for evaluation criteria based on array position
        if (isset($data['evaluation_criteria']) && is_array($data['evaluation_criteria'])) {
            foreach ($data['evaluation_criteria'] as $index => $criterion) {
                $data['evaluation_criteria'][$index]['order'] = $index + 1;
            }
        }

        return $data;
    }
}
