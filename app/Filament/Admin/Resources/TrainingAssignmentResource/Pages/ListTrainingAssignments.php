<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingAssignments extends ListRecords
{
    protected static string $resource = TrainingAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
