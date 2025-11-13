<?php

namespace App\Filament\Admin\Resources\SuspensionReasonResource\Pages;

use App\Filament\Admin\Resources\SuspensionReasonResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSuspensionReasons extends ListRecords
{
    protected static string $resource = SuspensionReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
