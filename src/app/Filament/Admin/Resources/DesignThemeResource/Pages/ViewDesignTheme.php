<?php

namespace App\Filament\Admin\Resources\DesignThemeResource\Pages;

use App\Filament\Admin\Resources\DesignThemeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDesignTheme extends ViewRecord
{
    protected static string $resource = DesignThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
