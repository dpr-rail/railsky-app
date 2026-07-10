<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Services\TrainingAssignmentService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTrainingAssignment extends EditRecord
{
    protected static string $resource = TrainingAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $newDeploymentLocationIds = $data['deployment_location_ids'] ?? [];
        unset($data['deployment_location_ids']); // not a real column on the model

        $record->update($data);

        if (! empty($newDeploymentLocationIds)) {
            $existingLocationIds = $record->routeLocationItems()
                ->whereNotNull('deployment_location_id')
                ->distinct()
                ->pluck('deployment_location_id')
                ->all();

            $addedLocationIds = array_diff($newDeploymentLocationIds, $existingLocationIds);

            if (! empty($addedLocationIds)) {
                app(TrainingAssignmentService::class)->addDeploymentLocations($record, $addedLocationIds);
            }
        }

        return $record;
    }
}
