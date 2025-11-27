<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Pages;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use App\Models\MonitoringCycle;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class ManageMonitoringCycleEvents extends Page
{
    protected static string $resource = MonitoringCycleResource::class;

    public function getView(): string
    {
        return 'filament.admin.monitoring-cycle.events';
    }

    public MonitoringCycle $record;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Zurück')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->record->id])),
        ];
    }

    protected function getViewData(): array
    {
        $startDate = now();
        $endDate = $startDate->copy()->addMonths($this->record->frequency_months);
        $totalDays = $startDate->diffInDays($endDate);
        $timelineEvents = collect();

        foreach ($this->record->events()->orderBy('due_after_days')->get() as $event) {
            // Generate occurrences based on recurrence settings
            $occurrences = $this->generateEventOccurrences($event, $startDate, $endDate);

            foreach ($occurrences as $occurrence) {
                $dueDate = $occurrence['dueDate'];
                $windowStart = $occurrence['windowStart'];
                $windowEnd = $occurrence['windowEnd'];

                $dayFromStart = $startDate->diffInDays($dueDate);
                $percentageFromStart = ($dayFromStart / $totalDays) * 100;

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
                    'occurrence' => $occurrence['occurrence'],
                ]);
            }
        }

        // Determine segment type
        if ($totalDays <= 90) {
            $segmentType = 'week';
            $segments = ceil($totalDays / 7);
        } elseif ($totalDays <= 730) {
            $segmentType = 'month';
            $segments = $this->record->frequency_months;
        } else {
            $segmentType = 'quarter';
            $segments = ceil($this->record->frequency_months / 3);
        }

        return [
            'record' => $this->record,
            'events' => $this->record->events()->orderBy('due_after_days')->get(),
            'cycle' => $this->record,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalDays' => $totalDays,
            'timelineEvents' => $timelineEvents->sortBy('dueDate')->values(),
            'segments' => $segments,
            'segmentType' => $segmentType,
            'eventDescriptions' => $this->generateEventDescriptions($this->record->events, $startDate, $endDate),
        ];
    }

    protected function generateEventOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();

        if (! $event->is_recurring) {
            // Single occurrence
            $dueDate = $event->calculateDueDate($startDate, $endDate);
            if ($dueDate) {
                $occurrences->push([
                    'dueDate' => $dueDate,
                    'windowStart' => $this->calculateWindowStart($event, $startDate, $endDate),
                    'windowEnd' => $this->calculateWindowEnd($event, $startDate, $endDate),
                    'occurrence' => 1,
                ]);
            }
        } else {
            // Multiple occurrences based on recurrence pattern
            switch ($event->recurrence_pattern) {
                case 'yearly':
                    $occurrences = $this->generateYearlyOccurrences($event, $startDate, $endDate);
                    break;
                case 'monthly':
                    $occurrences = $this->generateMonthlyOccurrences($event, $startDate, $endDate);
                    break;
                default:
                    // Fallback to single occurrence
                    $dueDate = $event->calculateDueDate($startDate, $endDate);
                    if ($dueDate) {
                        $occurrences->push([
                            'dueDate' => $dueDate,
                            'windowStart' => $this->calculateWindowStart($event, $startDate, $endDate),
                            'windowEnd' => $this->calculateWindowEnd($event, $startDate, $endDate),
                            'occurrence' => 1,
                        ]);
                    }
            }
        }

        return $occurrences;
    }

    protected function generateYearlyOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();

        // For absolute events, use calendar years, not cycle years
        $startYear = $startDate->year;
        $endYear = $endDate->year;

        for ($calendarYear = $startYear; $calendarYear <= $endYear; $calendarYear++) {
            // Calculate date for this calendar year
            $dueDate = $event->calculateAbsoluteDateForYear($calendarYear);

            if (! $dueDate || $dueDate->lt($startDate) || $dueDate->gt($endDate)) {
                continue;
            }

            // Calculate window start for this calendar year
            $windowStartDate = null;
            if ($event->absolute_window_start_month) {
                $windowStartDate = $event->calculateAbsoluteWindowStartDateForYear($calendarYear);
            }

            // If no specific window start configured, use cycle start as fallback
            if (! $windowStartDate || $windowStartDate->lt($startDate)) {
                $windowStartDate = $startDate;
            }

            // Calculate window end (should be the due date for absolute events)
            $windowEnd = $dueDate;

            $occurrences->push([
                'dueDate' => $dueDate,
                'windowStart' => $windowStartDate,
                'windowEnd' => $windowEnd,
                'occurrence' => $calendarYear - $startYear + 1,
            ]);
        }

        return $occurrences;
    }

    protected function generateMonthlyOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();
        $totalMonths = $startDate->diffInMonths($endDate);

        for ($month = 0; $month < $totalMonths; $month++) {
            $monthStartDate = $startDate->copy()->addMonths($month);
            $monthEndDate = $startDate->copy()->addMonths($month + 1);

            // Don't exceed cycle end date
            if ($monthStartDate->gt($endDate)) {
                break;
            }
            if ($monthEndDate->gt($endDate)) {
                $monthEndDate = $endDate;
            }

            $dueDate = $event->calculateDueDate($monthStartDate, $monthEndDate);
            if ($dueDate && $dueDate->lte($endDate)) {
                $occurrences->push([
                    'dueDate' => $dueDate,
                    'windowStart' => $this->calculateWindowStart($event, $monthStartDate, $monthEndDate),
                    'windowEnd' => $this->calculateWindowEnd($event, $monthStartDate, $monthEndDate),
                    'occurrence' => $month + 1,
                ]);
            }
        }

        return $occurrences;
    }

    protected function calculateWindowStart($event, $startDate, $endDate)
    {
        $theoreticalWindowStart = null;
        $windowEnd = $this->calculateWindowEnd($event, $startDate, $endDate);

        // For absolute scheduling, first check if user defined absolute window start dates
        if ($event->scheduling_type === 'absolute') {
            $absoluteWindowStart = $event->calculateAbsoluteWindowStartDate($startDate, $endDate);
            if ($absoluteWindowStart) {
                $theoreticalWindowStart = $absoluteWindowStart;
            } elseif ($event->due_after_days) {
                // Fallback: use due_after_days if available
                $theoreticalWindowStart = $startDate->copy()->addDays($event->due_after_days);
            } else {
                // Default fallback for absolute events: window starts at cycle start
                return $startDate;
            }
        } else {
            // For relative scheduling, check for user-defined window start configuration
            if ($event->window_start_type) {
                switch ($event->window_start_type) {
                    case 'relative_days':
                        if ($event->window_start_days !== null) {
                            $theoreticalWindowStart = $startDate->copy()->addDays($event->window_start_days);
                        }
                        break;

                    case 'absolute_date':
                        if ($event->window_start_absolute_month) {
                            $windowStartDate = $this->calculateRelativeAbsoluteWindowStart($event, $startDate, $endDate);
                            if ($windowStartDate) {
                                $theoreticalWindowStart = $windowStartDate;
                            }
                        }
                        break;
                }
            } elseif ($event->due_after_days) {
                // Fallback: For relative scheduling, calculate based on due_after_days
                $theoreticalWindowStart = $startDate->copy()->addDays($event->due_after_days);
            } else {
                return $startDate;
            }
        }

        // Apply cycle boundary logic:
        // 1. If theoretical window start is before period start, use period start
        // 2. If theoretical window start is after window end, use period start (invalid window)
        if ($theoreticalWindowStart) {
            if ($theoreticalWindowStart->lt($startDate)) {
                return $startDate;
            }

            if ($windowEnd && $theoreticalWindowStart->gt($windowEnd)) {
                return $startDate;
            }
        }

        return $theoreticalWindowStart ?: $startDate;
    }

    protected function calculateWindowEnd($event, $startDate, $endDate)
    {
        // For absolute scheduling (specific dates), the window ends at the due date
        if ($event->scheduling_type === 'absolute') {
            $dueDate = $event->calculateDueDate($startDate, $endDate);

            return $dueDate ? $dueDate : $endDate;
        }

        // For relative scheduling, calculate based on due_before_days
        $windowEnd = $endDate;
        if ($event->due_before_days) {
            $windowEnd = $endDate->copy()->subDays($event->due_before_days);
        }

        return $windowEnd;
    }

    protected function calculateRelativeAbsoluteWindowStart($event, $startDate, $endDate)
    {
        // For relative events with absolute window start dates,
        // calculate the closest matching date within the monitoring period
        $targetYear = $startDate->year;

        // Try the start year first
        $windowStartDate = $this->calculateAbsoluteWindowStartForYear($event, $targetYear);

        // If the date is before the monitoring start, try the next year
        if ($windowStartDate && $windowStartDate->lt($startDate)) {
            $nextYearDate = $this->calculateAbsoluteWindowStartForYear($event, $targetYear + 1);
            if ($nextYearDate && $nextYearDate->lte($endDate)) {
                $windowStartDate = $nextYearDate;
            }
        }

        // If the date is after the monitoring end, try the previous year
        if ($windowStartDate && $windowStartDate->gt($endDate)) {
            $prevYearDate = $this->calculateAbsoluteWindowStartForYear($event, $targetYear - 1);
            if ($prevYearDate && $prevYearDate->gte($startDate)) {
                $windowStartDate = $prevYearDate;
            }
        }

        // Return null if the calculated date is outside the monitoring period
        if ($windowStartDate && $windowStartDate->between($startDate, $endDate)) {
            return $windowStartDate;
        }

        return null;
    }

    protected function calculateAbsoluteWindowStartForYear($event, $year)
    {
        if (! $event->window_start_absolute_month) {
            return null;
        }

        try {
            switch ($event->window_start_absolute_day_type) {
                case 'date':
                    if ($event->window_start_absolute_day) {
                        return \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, $event->window_start_absolute_day);
                    }
                    break;

                case 'relative_weekday':
                    if ($event->window_start_absolute_weekday !== null && $event->window_start_absolute_week_occurrence) {
                        // Use simple Carbon date manipulation for nth weekday
                        $firstDay = \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, 1);
                        $targetWeekday = $event->window_start_absolute_weekday; // 1=Monday, 7=Sunday
                        $occurrence = $event->window_start_absolute_week_occurrence;

                        // Find first occurrence of target weekday
                        $firstOccurrence = $firstDay->copy()->next($targetWeekday);
                        if ($firstOccurrence->month != $event->window_start_absolute_month) {
                            $firstOccurrence = $firstDay->copy()->previous($targetWeekday)->next($targetWeekday);
                        }

                        // Calculate nth occurrence
                        if ($occurrence > 0) {
                            return $firstOccurrence->addWeeks($occurrence - 1);
                        } else { // -1 means last occurrence
                            $lastDay = $firstDay->copy()->endOfMonth();

                            return $lastDay->previous($targetWeekday);
                        }
                    }
                    break;
            }

            // Fallback: First day of the month if no specific date rules
            return \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, 1);

        } catch (\Exception $e) {
            return null;
        }
    }

    protected function generateEventDescriptions($events, $startDate, $endDate)
    {
        $descriptions = [];

        foreach ($events as $event) {
            $windowStart = $this->calculateWindowStart($event, $startDate, $endDate);
            $windowEnd = $this->calculateWindowEnd($event, $startDate, $endDate);

            // Calculate days from cycle start/end
            $windowStartDays = $startDate->diffInDays($windowStart);
            $windowEndDays = $startDate->diffInDays($windowEnd);
            $daysBeforeEnd = $endDate->diffInDays($windowEnd);

            $description = '';

            // Window start description
            if ($event->scheduling_type === 'absolute') {
                if ($event->absolute_window_start_month) {
                    $description .= "Zeitfenster ab {$windowStart->format('d.m.Y')}";
                } else {
                    $description .= "Zeitfenster ab Fälligkeitsdatum ({$windowStart->format('d.m.Y')})";
                }
            } else {
                // Relative event
                if ($event->window_start_type === 'relative_days' && $event->window_start_days !== null) {
                    $description .= "Zeitfenster ab Tag {$event->window_start_days}";
                } elseif ($event->window_start_type === 'absolute_date' && $event->window_start_absolute_month) {
                    $description .= "Zeitfenster ab {$windowStart->format('d.m.Y')}";
                } elseif ($event->due_after_days) {
                    $description .= "Zeitfenster ab Tag {$event->due_after_days}";
                } else {
                    $description .= 'Zeitfenster sofort';
                }
            }

            // Window end description
            if ($event->scheduling_type === 'absolute') {
                $description .= " - bis {$windowEnd->format('d.m.Y')}";
            } else {
                if ($event->due_before_days) {
                    $description .= " - bis {$event->due_before_days} Tage vor Ende";
                } else {
                    $description .= ' - bis Ende';
                }
            }

            // Duration if available
            if ($windowStart && $windowEnd) {
                $durationDays = $windowStart->diffInDays($windowEnd);
                if ($durationDays > 0) {
                    $description .= " ({$durationDays} Tage)";
                }
            }

            $descriptions[$event->id] = $description;
        }

        return $descriptions;
    }
}
