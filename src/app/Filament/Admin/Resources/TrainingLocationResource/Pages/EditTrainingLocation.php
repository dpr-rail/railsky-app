<?php

namespace App\Filament\Admin\Resources\TrainingLocationResource\Pages;

use App\Filament\Admin\Resources\TrainingLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainingLocation extends EditRecord
{
    protected static string $resource = TrainingLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
