<?php

namespace App\Filament\Admin\Resources\OperationalDivisionResource\Pages;

use App\Filament\Admin\Resources\OperationalDivisionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOperationalDivisions extends ListRecords
{
    protected static string $resource = OperationalDivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
