<?php

namespace App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageAuthorityReportSettings extends ManageRecords
{
    protected static string $resource = AuthorityReportSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Einstellungen erstellen')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['tenant_id'] = Auth::user()->tenant_id;
                    return $data;
                })
                ->visible(fn () => !$this->getTableQuery()->exists()),
        ];
    }

    public function getTitle(): string
    {
        return 'Behördenmeldungen - Einstellungen';
    }

    public function getHeading(): string
    {
        return 'Behördenmeldungen - Einstellungen';
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}
