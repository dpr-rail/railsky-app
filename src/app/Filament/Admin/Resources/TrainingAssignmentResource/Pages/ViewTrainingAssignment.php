<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTrainingAssignment extends ViewRecord
{
    protected static string $resource = TrainingAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
