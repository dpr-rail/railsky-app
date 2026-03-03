<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;

use App\Filament\Admin\Resources\ZlbConfigurationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListZlbConfigurations extends ListRecords
{
    protected static string $resource = ZlbConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
