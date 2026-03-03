<?php

namespace App\Filament\Admin\Resources\InfTimetablePriceResource\Pages;

use App\Filament\Admin\Resources\InfTimetablePriceResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTimetablePrice extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTimetablePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
