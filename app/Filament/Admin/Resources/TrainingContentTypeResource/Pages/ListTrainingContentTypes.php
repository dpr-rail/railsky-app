<?php

namespace App\Filament\Admin\Resources\TrainingContentTypeResource\Pages;

use App\Filament\Admin\Resources\TrainingContentTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingContentTypes extends ListRecords
{
    protected static string $resource = TrainingContentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
