<?php

namespace App\Filament\Admin\Resources\SecurityEventResource\Pages;

use App\Filament\Admin\Resources\SecurityEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSecurityEvent extends EditRecord
{
    protected static string $resource = SecurityEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
