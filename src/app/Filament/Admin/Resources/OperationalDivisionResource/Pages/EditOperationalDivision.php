<?php

namespace App\Filament\Admin\Resources\OperationalDivisionResource\Pages;

use App\Filament\Admin\Resources\OperationalDivisionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOperationalDivision extends EditRecord
{
    protected static string $resource = OperationalDivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
