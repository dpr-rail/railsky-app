<?php

namespace App\Filament\Admin\Resources\DesignThemeResource\Pages;

use App\Filament\Admin\Resources\DesignThemeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDesignThemes extends ListRecords
{
    protected static string $resource = DesignThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
