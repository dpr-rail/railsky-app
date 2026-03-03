<?php

namespace App\Filament\Admin\Resources\TrainingLocationResource\Pages;

use App\Filament\Admin\Resources\TrainingLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingLocations extends ListRecords
{
    protected static string $resource = TrainingLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
