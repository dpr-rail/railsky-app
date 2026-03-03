<?php

namespace App\Filament\Admin\Resources\TrainingRouteResource\Pages;

use App\Filament\Admin\Resources\TrainingRouteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingRoutes extends ListRecords
{
    protected static string $resource = TrainingRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
