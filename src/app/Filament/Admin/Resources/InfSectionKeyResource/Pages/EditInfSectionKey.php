<?php

namespace App\Filament\Admin\Resources\InfSectionKeyResource\Pages;

use App\Filament\Admin\Resources\InfSectionKeyResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfSectionKey extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfSectionKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
