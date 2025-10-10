<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use App\Models\MonitoringEventType;
use App\Models\Translation;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEmployeeMonitoringEventExecutions extends ListRecords
{
    protected static string $resource = EmployeeMonitoringEventExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - events are generated automatically
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make(Translation::getTranslation('railsky.tabs.all', 'Alle'))
                ->badge(fn () => \App\Models\EmployeeMonitoringEventExecution::count()),
        ];

        // Get all monitoring event types that the user has access to
        $eventTypes = MonitoringEventType::all();

        foreach ($eventTypes as $eventType) {
            $tabs[$eventType->code] = Tab::make($eventType->name)
                ->badge(fn () => \App\Models\EmployeeMonitoringEventExecution::query()
                    ->whereHas('monitoringEvent', function (Builder $query) use ($eventType) {
                        $query->where('monitoring_event_type_id', $eventType->id);
                    })
                    ->count()
                )
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereHas('monitoringEvent', function (Builder $subQuery) use ($eventType) {
                        $subQuery->where('monitoring_event_type_id', $eventType->id);
                    })
                );
        }

        return $tabs;
    }
}
