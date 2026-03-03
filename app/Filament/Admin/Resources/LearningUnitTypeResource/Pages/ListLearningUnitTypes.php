<?php

namespace App\Filament\Admin\Resources\LearningUnitTypeResource\Pages;

use App\Filament\Admin\Resources\LearningUnitTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLearningUnitTypes extends ListRecords
{
    protected static string $resource = LearningUnitTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
