<?php

namespace App\Filament\Admin\Resources\DesignThemeResource\Pages;

use App\Filament\Admin\Resources\DesignThemeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDesignTheme extends EditRecord
{
    protected static string $resource = DesignThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
