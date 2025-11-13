<?php

namespace App\Filament\Admin\Resources\SuspensionReasonResource\Pages;

use App\Filament\Admin\Resources\SuspensionReasonResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSuspensionReason extends EditRecord
{
    protected static string $resource = SuspensionReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
