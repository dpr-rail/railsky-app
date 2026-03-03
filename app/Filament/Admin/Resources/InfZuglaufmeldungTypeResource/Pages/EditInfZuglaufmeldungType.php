<?php

namespace App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource\Pages;

use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfZuglaufmeldungType extends EditRecord
{
    protected static string $resource = InfZuglaufmeldungTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
