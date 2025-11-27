<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Widgets;

use App\Models\MonitoringCycle;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

class EventsGanttWidget extends Widget
{
    protected string $view = 'monitoring-cycle.events-gantt-widget';

    public ?Model $record = null;

    protected function getViewData(): array
    {
        if (! $this->record instanceof MonitoringCycle) {
            return [
                'events' => collect(),
                'timelineEvents' => collect(),
                'startDate' => now(),
                'endDate' => now(),
                'totalDays' => 0,
                'segments' => 0,
                'segmentType' => 'month',
                'cycle' => null,
            ];
        }

        $record = $this->record;
        $startDate = now();
        $endDate = $startDate->copy()->addMonths($record->frequency_months);
        $totalDays = $startDate->diffInDays($endDate);
        $timelineEvents = collect();

        foreach ($record->events()->orderBy('due_after_days')->get() as $event) {
            // Calculate due dates for this event
            $dueDate = $event->calculateDueDate($startDate, $endDate);
            if (! $dueDate) {
                continue;
            }

            $dayFromStart = $startDate->diffInDays($dueDate);
            $percentageFromStart = ($dayFromStart / $totalDays) * 100;

            // Calculate time window
            $windowStart = $startDate;
            $windowEnd = $endDate;

            if ($event->scheduling_type === 'relative') {
                if ($event->due_after_days && $event->due_before_days) {
                    $windowStart = $startDate->copy()->addDays($event->due_after_days);
                    $windowEnd = $endDate->copy()->subDays($event->due_before_days);
                } elseif ($event->due_after_days) {
                    $windowStart = $startDate->copy()->addDays($event->due_after_days);
                    $windowEnd = $endDate;
                } elseif ($event->due_before_days) {
                    $windowStart = $startDate;
                    $windowEnd = $endDate->copy()->subDays($event->due_before_days);
                }
            }

            $windowStartPercent = ($startDate->diffInDays($windowStart) / $totalDays) * 100;
            $windowEndPercent = ($startDate->diffInDays($windowEnd) / $totalDays) * 100;
            $windowWidth = max($windowEndPercent - $windowStartPercent, 2);

            $timelineEvents->push([
                'event' => $event,
                'dueDate' => $dueDate,
                'percentageFromStart' => $percentageFromStart,
                'windowStart' => $windowStart,
                'windowEnd' => $windowEnd,
                'windowStartPercent' => $windowStartPercent,
                'windowWidth' => $windowWidth,
            ]);
        }

        // Determine segment type
        if ($totalDays <= 90) {
            $segmentType = 'week';
            $segments = ceil($totalDays / 7);
        } elseif ($totalDays <= 730) {
            $segmentType = 'month';
            $segments = $record->frequency_months;
        } else {
            $segmentType = 'quarter';
            $segments = ceil($record->frequency_months / 3);
        }

        return [
            'record' => $record,
            'events' => $record->events()->with('eventType')->orderBy('due_after_days')->get(),
            'cycle' => $record,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalDays' => $totalDays,
            'timelineEvents' => $timelineEvents->sortBy('dueDate'),
            'segments' => $segments,
            'segmentType' => $segmentType,
        ];
    }
}
