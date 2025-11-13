<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Pages;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMonitoringCycle extends ViewRecord
{
    protected static string $resource = MonitoringCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('manage_events')
                ->label('Events & Gantt Chart')
                ->icon('heroicon-o-calendar-days')
                ->color('info')
                ->url(fn (): string => static::getResource()::getUrl('events', ['record' => $this->getRecord()->id])),
        ];
    }

    protected function getViewData(): array
    {
        $startDate = now();

        return [
            'events' => $this->record->events()->orderBy('due_after_days')->get(),
            'cycle' => $this->record,
            'startDate' => $startDate,
            'endDate' => $startDate->copy()->addMonths($this->record->frequency_months),
        ];
    }
}
