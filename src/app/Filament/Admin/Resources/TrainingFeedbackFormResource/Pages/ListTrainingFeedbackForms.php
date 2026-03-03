<?php

namespace App\Filament\Admin\Resources\TrainingFeedbackFormResource\Pages;

use App\Filament\Admin\Resources\TrainingFeedbackFormResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingFeedbackForms extends ListRecords
{
    protected static string $resource = TrainingFeedbackFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
