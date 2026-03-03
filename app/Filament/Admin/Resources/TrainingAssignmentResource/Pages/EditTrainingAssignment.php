<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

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
}
