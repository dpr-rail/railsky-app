<?php

namespace App\Filament\Admin\Resources\InfElementTypeResource\Pages;

use App\Filament\Admin\Resources\InfElementTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfElementType extends EditRecord
{
    protected static string $resource = InfElementTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => $this->record->can_delete),
        ];
    }
}
