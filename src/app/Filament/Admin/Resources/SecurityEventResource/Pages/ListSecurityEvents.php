<?php

namespace App\Filament\Admin\Resources\SecurityEventResource\Pages;

use App\Filament\Admin\Resources\SecurityEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSecurityEvents extends ListRecords
{
    protected static string $resource = SecurityEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}