<?php

namespace App\Filament\Admin\Resources\TrainingFeedbackFormResource\Pages;

use App\Filament\Admin\Resources\TrainingFeedbackFormResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainingFeedbackForm extends EditRecord
{
    protected static string $resource = TrainingFeedbackFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
