<?php

namespace App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainingManagerFunctionAssignment extends EditRecord
{
    protected static string $resource = TrainingManagerFunctionAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
