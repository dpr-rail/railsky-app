<?php

namespace App\Filament\Admin\Resources\InfDefectResource\Pages;

use App\Filament\Admin\Resources\InfDefectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfDefect extends EditRecord
{
    protected static string $resource = InfDefectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
