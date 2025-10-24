<?php

namespace App\Filament\Resources\AuthorityReports\Pages;

use App\Filament\Resources\AuthorityReports\AuthorityReportResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAuthorityReport extends ViewRecord
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
