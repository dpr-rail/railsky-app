<?php

namespace App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Pages;

use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\FunctionAssignmentDivisionVisibilityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFunctionAssignmentDivisionVisibility extends EditRecord
{
    protected static string $resource = FunctionAssignmentDivisionVisibilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
