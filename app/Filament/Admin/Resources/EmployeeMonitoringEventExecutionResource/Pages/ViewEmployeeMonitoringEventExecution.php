<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployeeMonitoringEventExecution extends ViewRecord
{
    protected static string $resource = EmployeeMonitoringEventExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }
}
