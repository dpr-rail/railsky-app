<?php

namespace App\Filament\Admin\Resources\InfElementResource\Pages;

use App\Filament\Admin\Resources\InfElementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfElements extends ListRecords
{
    protected static string $resource = InfElementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
