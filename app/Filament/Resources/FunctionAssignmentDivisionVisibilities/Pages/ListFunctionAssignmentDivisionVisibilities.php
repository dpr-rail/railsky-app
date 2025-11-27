<?php

namespace App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Pages;

use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\FunctionAssignmentDivisionVisibilityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFunctionAssignmentDivisionVisibilities extends ListRecords
{
    protected static string $resource = FunctionAssignmentDivisionVisibilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
