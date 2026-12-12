<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Services\TrainingAssignmentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTrainingAssignment extends CreateRecord
{
    protected static string $resource = TrainingAssignmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Extract deployment_location_ids before creating the assignment
        // The service will handle auto-filling based on this
        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $service = app(TrainingAssignmentService::class);

        // Use the service to create assignment with auto-fill
        return $service->createAssignment($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Training assignment created with auto-filled requirements';
    }
}
