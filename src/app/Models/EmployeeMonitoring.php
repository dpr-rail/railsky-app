<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMonitoring extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'monitoring_cycle_id',
        'reason',
        'created_by',
        'monitoring_type',
        'start_date',
        'end_date',
        'status',
        'supervisor_employee_id',
        'assessment_criteria',
        'performance_score',
        'strengths',
        'weaknesses',
        'improvement_areas',
        'action_plan',
        'follow_up_required',
        'follow_up_date',
        'notes',
        'attachments',
        'completed_at',
        'completed_by_employee_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'follow_up_date' => 'date',
        'completed_at' => 'datetime',
        'follow_up_required' => 'boolean',
        'assessment_criteria' => 'array',
        'attachments' => 'array',
        'performance_score' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'completed_by_employee_id');
    }

    public function monitoringCycle(): BelongsTo
    {
        return $this->belongsTo(MonitoringCycle::class);
    }

    public function eventExecutions(): HasMany
    {
        return $this->hasMany(EmployeeMonitoringEventExecution::class);
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'completed' &&
               $this->end_date &&
               $this->end_date->isPast();
    }

    public function requiresFollowUp(): bool
    {
        return $this->follow_up_required &&
               $this->follow_up_date &&
               $this->follow_up_date->isPast() &&
               $this->status !== 'completed';
    }

    protected static function booted(): void
    {
        static::created(function (EmployeeMonitoring $employeeMonitoring) {
            $employeeMonitoring->generateEventExecutions();
        });

        static::updated(function (EmployeeMonitoring $employeeMonitoring) {
            // Regenerate events if monitoring cycle changed
            if ($employeeMonitoring->isDirty('monitoring_cycle_id') ||
                $employeeMonitoring->isDirty('start_date') ||
                $employeeMonitoring->isDirty('end_date')) {
                $employeeMonitoring->regenerateEventExecutions();
            }
        });
    }

    public function generateEventExecutions(): void
    {
        if (! $this->monitoringCycle || ! $this->start_date || ! $this->end_date) {
            return;
        }

        $events = $this->monitoringCycle->events()->get();
        $startDate = Carbon::parse($this->start_date);
        $endDate = Carbon::parse($this->end_date);

        foreach ($events as $event) {
            $this->createEventExecutionsForEvent($event, $startDate, $endDate);
        }
    }

    public function regenerateEventExecutions(): void
    {
        // Delete existing event executions
        $this->eventExecutions()->delete();

        // Generate new ones
        $this->generateEventExecutions();
    }

    private function createEventExecutionsForEvent(MonitoringEvent $event, Carbon $startDate, Carbon $endDate): void
    {
        // Use the same logic as in the preview - generate occurrences
        $occurrences = $this->generateEventOccurrences($event, $startDate, $endDate);

        foreach ($occurrences as $occurrence) {
            $this->createEventExecution($event, $occurrence['dueDate'], $startDate, $endDate, $occurrence['occurrence'], $occurrence['windowStart'], $occurrence['windowEnd']);
        }
    }

    private function generateEventOccurrences($event, $startDate, $endDate)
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

    private function createEventExecution(MonitoringEvent $event, Carbon $dueDate, Carbon $monitoringStart, Carbon $monitoringEnd, int $occurrence = 1, ?Carbon $windowStart = null, ?Carbon $windowEnd = null): void
    {
        $eventName = $event->name;
        if ($occurrence > 1) {
            $eventName .= " ({$occurrence}.)";
        }

        // Use provided window dates if available, otherwise calculate
        if (! $windowStart || ! $windowEnd) {
            // Fallback calculation if window dates not provided
            if ($event->window_start_type === 'relative_days' && $event->window_start_days !== null) {
                $windowStart = $monitoringStart->copy()->addDays($event->window_start_days);
                $windowEnd = $windowStart->copy()->addDays(30);
            } else {
                $windowStart = $dueDate->copy()->subDays(7);
                $windowEnd = $dueDate->copy()->addDays(7);
            }

            // Ensure window is within monitoring period
            $windowStart = max($windowStart, $monitoringStart);
            $windowEnd = min($windowEnd, $monitoringEnd);
        }

        EmployeeMonitoringEventExecution::create([
            'employee_monitoring_id' => $this->id,
            'monitoring_event_id' => $event->id,
            'due_date' => $dueDate->toDateString(),
            'window_start_date' => $windowStart->toDateString(),
            'window_end_date' => $windowEnd->toDateString(),
            'occurrence_number' => $occurrence,
            'event_type' => $event->eventType->name ?? '',
            'name' => $eventName,
            'status' => EmployeeMonitoringEventExecution::STATUS_ALLOCATED,
            'notes' => "Automatically generated from monitoring cycle: {$this->monitoringCycle->name}",
        ]);
    }

    // Helper methods copied from EmployeeMonitoringResource for consistent calculations
    private function generateYearlyOccurrences($event, $startDate, $endDate)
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

    private function generateMonthlyOccurrences($event, $startDate, $endDate)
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

    private function calculateWindowStart($event, $startDate, $endDate)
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

    private function calculateWindowEnd($event, $startDate, $endDate)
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

    private function calculateRelativeAbsoluteWindowStart($event, $startDate, $endDate)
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

    private function calculateAbsoluteWindowStartForYear($event, $year)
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
}
