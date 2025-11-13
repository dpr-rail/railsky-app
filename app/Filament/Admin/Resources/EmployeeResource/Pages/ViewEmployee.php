<?php

namespace App\Filament\Admin\Resources\EmployeeResource\Pages;

use App\Filament\Admin\Resources\EmployeeResource;
use App\Models\Translation;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('overview')
                ->label(Translation::getTranslation('railsky.actions.overview', 'Detailübersicht'))
                ->icon('heroicon-o-eye')
                ->url(fn () => static::getResource()::getUrl('overview', ['record' => $this->record]))
                ->color('info'),
            Actions\EditAction::make(),
        ];
    }
}
