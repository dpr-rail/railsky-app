<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use App\Models\Translation;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;

class ViewEmployeeMonitoringEventExecution extends ViewRecord
{
    protected static string $resource = EmployeeMonitoringEventExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(Translation::getTranslation('railsky.actions.back', 'Zurück'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn() => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }
}
