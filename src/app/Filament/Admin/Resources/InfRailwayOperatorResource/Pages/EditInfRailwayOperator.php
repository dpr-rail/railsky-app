<?php

namespace App\Filament\Admin\Resources\InfRailwayOperatorResource\Pages;

use App\Filament\Admin\Resources\InfRailwayOperatorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfRailwayOperator extends EditRecord
{
    protected static string $resource = InfRailwayOperatorResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
