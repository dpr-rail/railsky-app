<?php

namespace App\Filament\Admin\Resources\TrainingContentTypeResource\Pages;

use App\Filament\Admin\Resources\TrainingContentTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainingContentType extends EditRecord
{
    protected static string $resource = TrainingContentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
