<?php

namespace App\Filament\Resources\AuthorityReportSettings\Pages;

use App\Filament\Resources\AuthorityReportSettings\AuthorityReportSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAuthorityReportSettings extends ManageRecords
{
    protected static string $resource = AuthorityReportSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
