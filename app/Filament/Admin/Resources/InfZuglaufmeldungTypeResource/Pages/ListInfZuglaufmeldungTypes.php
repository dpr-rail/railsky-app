<?php

namespace App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource\Pages;

use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfZuglaufmeldungTypes extends ListRecords
{
    protected static string $resource = InfZuglaufmeldungTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
