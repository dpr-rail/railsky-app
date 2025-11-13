<?php

namespace App\Filament\Admin\Resources\MonitoringEventResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonitoringEvent extends CreateRecord
{
    protected static string $resource = MonitoringEventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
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
