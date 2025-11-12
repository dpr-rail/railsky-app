<?php

namespace App\Filament\Admin\Resources\AuthorityReportResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAuthorityReports extends ListRecords
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
