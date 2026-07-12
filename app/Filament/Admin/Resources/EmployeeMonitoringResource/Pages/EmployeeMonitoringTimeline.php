<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Models\EmployeeMonitoring;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class EmployeeMonitoringTimeline extends Page
{
    protected static string $resource = EmployeeMonitoringResource::class;

    public EmployeeMonitoring $record;

    public function getView(): string
    {
        return 'filament.admin.employee-monitoring.timeline';
    }

    public function mount($record): void
    {
        if ($record instanceof EmployeeMonitoring) {
            $this->record = $record;
        } else {
            $this->record = EmployeeMonitoring::findOrFail($record);
        }
    }

    public function getTitle(): string
    {
        return __('railsky.pages.employee_monitoring_timeline.title', [
            'name' => "{$this->record->employee->first_name} {$this->record->employee->last_name}",
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back_to_events')
                ->label(__('railsky.actions.back_to_events'))
                ->icon('heroicon-o-calendar-days')
                ->url(fn (): string => static::getResource()::getUrl('events', ['record' => $this->record->id])),
            Actions\Action::make('back')
                ->label(__('railsky.actions.back_to_overview'))
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record->id])),
        ];
    }

    public function getViewData(): array
    {
        $employeeMonitoring = $this->record;
        $monitoringCycle = $employeeMonitoring->monitoringCycle;

        if (! $monitoringCycle) {
            return [
                'events' => collect(),
                'timelineEvents' => [],
                'eventDescriptions' => [],
                'startDate' => now(),
                'endDate' => now()->addYear(),
            ];
        }

        // Use the actual stored event executions instead of generating new ones
        $eventExecutions = $employeeMonitoring->eventExecutions()->with('monitoringEvent.eventType')->get();
        $startDate = Carbon::parse($employeeMonitoring->start_date);
        $endDate = Carbon::parse($employeeMonitoring->end_date);

        $timelineEvents = [];
        $eventDescriptions = [];

        foreach ($eventExecutions as $execution) {
            $event = $execution->monitoringEvent;
            if (! $event) {
                continue;
            }

            // Skip if required dates are missing
            if (! $execution->due_date || ! $execution->window_start_date || ! $execution->window_end_date) {
                continue;
            }

            $timelineEvents[] = [
                'event' => $event,
                'dueDate' => $execution->due_date->toDateString(),
                'windowStart' => $execution->window_start_date->toDateString(),
                'windowEnd' => $execution->window_end_date->toDateString(),
                'occurrence' => $execution->occurrence_number ?? 1,
                'status' => $execution->status,
                'planned_at' => $execution->planned_date ? $execution->planned_date->format('Y-m-d') : null,
                'executed_at' => $execution->executed_at ? $execution->executed_at->format('Y-m-d') : null,
                'completed_at' => $execution->completed_at ? $execution->completed_at->toIso8601String() : null,
                'is_mandatory' => $event->is_mandatory,
            ];

            $eventDescriptions[$event->id.'_'.($execution->occurrence_number ?? 1)] =
                $execution->window_start_date->format('d.m.Y').' - '.$execution->window_end_date->format('d.m.Y');
        }

        return [
            'record' => $employeeMonitoring,
            'events' => $monitoringCycle->events()->with('eventType')->get(),
            'timelineEvents' => $timelineEvents,
            'eventDescriptions' => $eventDescriptions,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
    }
}
