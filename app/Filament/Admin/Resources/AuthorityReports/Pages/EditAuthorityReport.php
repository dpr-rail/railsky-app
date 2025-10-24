<?php

namespace App\Filament\Resources\AuthorityReports\Pages;

use App\Filament\Resources\AuthorityReports\AuthorityReportResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAuthorityReport extends EditRecord
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
