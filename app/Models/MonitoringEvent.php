<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MonitoringEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'monitoring_cycle_id',
        'monitoring_event_type_id',
        'name',
        'description',
        'is_mandatory',
        'evaluation_criteria',
        'instructions',
        'observation_templates',
        'recommendation_templates',
        'required_documentation',
        'due_after_days',
        'due_before_days',
        'duration_minutes',
        'allows_early_completion',
        'reminder_days_before',
        'scheduling_type',
        'absolute_month',
        'absolute_day_type',
        'absolute_day',
        'absolute_weekday',
        'absolute_week_occurrence',
        'absolute_date_rules',
        'absolute_window_start_month',
        'absolute_window_start_day_type',
        'absolute_window_start_day',
        'absolute_window_start_weekday',
        'absolute_window_start_week_occurrence',
        'absolute_window_start_date_rules',
        'window_start_type',
        'window_start_days',
        'window_start_absolute_month',
        'window_start_absolute_day_type',
        'window_start_absolute_day',
        'window_start_absolute_weekday',
        'window_start_absolute_week_occurrence',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_interval',
        'max_occurrences',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'evaluation_criteria' => 'array',
        'observation_templates' => 'array',
        'recommendation_templates' => 'array',
        'required_documentation' => 'array',
        'allows_early_completion' => 'boolean',
        'due_after_days' => 'integer',
        'due_before_days' => 'integer',
        'duration_minutes' => 'integer',
        'reminder_days_before' => 'integer',
        'absolute_month' => 'integer',
        'absolute_day' => 'integer',
        'absolute_weekday' => 'integer',
        'absolute_week_occurrence' => 'integer',
        'absolute_date_rules' => 'array',
        'absolute_window_start_month' => 'integer',
        'absolute_window_start_day' => 'integer',
        'absolute_window_start_weekday' => 'integer',
        'absolute_window_start_week_occurrence' => 'integer',
        'absolute_window_start_date_rules' => 'array',
        'window_start_days' => 'integer',
        'window_start_absolute_month' => 'integer',
        'window_start_absolute_day' => 'integer',
        'window_start_absolute_weekday' => 'integer',
        'window_start_absolute_week_occurrence' => 'integer',
        'is_recurring' => 'boolean',
        'recurrence_interval' => 'integer',
        'max_occurrences' => 'integer',
    ];

    // Event Types
    const EVENT_TYPES = [
        'observation' => 'Beobachtung',
        'assessment' => 'Bewertung',
        'interview' => 'Gespräch',
        'test' => 'Test',
        'review' => 'Überprüfung',
        'incident' => 'Vorfall',
    ];

    public function monitoringCycle(): BelongsTo
    {
        return $this->belongsTo(MonitoringCycle::class);
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(MonitoringEventType::class, 'monitoring_event_type_id');
    }

    // Alias for consistency with other models
    public function monitoringEventType(): BelongsTo
    {
        return $this->belongsTo(MonitoringEventType::class, 'monitoring_event_type_id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(EmployeeMonitoringEventExecution::class);
    }

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Calculate the due date for this event within a specific monitoring period
     */
    public function calculateDueDate(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): ?\Carbon\Carbon
    {
        switch ($this->scheduling_type) {
            case 'absolute':
                return $this->calculateAbsoluteDueDate($monitoringStartDate, $monitoringEndDate);
            case 'hybrid':
                $absoluteDate = $this->calculateAbsoluteDueDate($monitoringStartDate, $monitoringEndDate);
                $relativeDate = $this->calculateRelativeDueDate($monitoringStartDate, $monitoringEndDate);
                // Use absolute date if within monitoring period, otherwise fall back to relative
                if ($absoluteDate && $absoluteDate->between($monitoringStartDate, $monitoringEndDate)) {
                    return $absoluteDate;
                }

                return $relativeDate;
            default: // 'relative'
                return $this->calculateRelativeDueDate($monitoringStartDate, $monitoringEndDate);
        }
    }

    private function calculateRelativeDueDate(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): ?\Carbon\Carbon
    {
        if ($this->due_after_days && $this->due_before_days) {
            $afterDate = $monitoringStartDate->copy()->addDays($this->due_after_days);
            $beforeDate = $monitoringEndDate->copy()->subDays($this->due_before_days);

            return $afterDate->gt($beforeDate) ? $afterDate : $afterDate;
        } elseif ($this->due_after_days) {
            return $monitoringStartDate->copy()->addDays($this->due_after_days);
        } elseif ($this->due_before_days) {
            return $monitoringEndDate->copy()->subDays($this->due_before_days);
        }

        $totalDays = $monitoringStartDate->diffInDays($monitoringEndDate);

        return $monitoringStartDate->copy()->addDays($totalDays / 2);
    }

    private function calculateAbsoluteDueDate(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): ?\Carbon\Carbon
    {
        $allDates = $this->calculateAllAbsoluteDueDates($monitoringStartDate, $monitoringEndDate);

        return ! empty($allDates) ? $allDates[0] : null;
    }

    /**
     * Calculate all occurrences of this absolute event within the monitoring period
     */
    public function calculateAllAbsoluteDueDates(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): array
    {
        if (! $this->absolute_month) {
            return [];
        }

        $startYear = $monitoringStartDate->year;
        $endYear = $monitoringEndDate->year;
        $possibleDates = [];
        $occurrenceCount = 0;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $date = $this->calculateAbsoluteDateForYear($year);

            if ($date && $date->between($monitoringStartDate, $monitoringEndDate)) {
                $possibleDates[] = $date;
                $occurrenceCount++;

                // Check max occurrences limit
                if ($this->max_occurrences && $occurrenceCount >= $this->max_occurrences) {
                    break;
                }

                // If not recurring, only return first occurrence
                if (! $this->is_recurring) {
                    break;
                }
            }
        }

        return $possibleDates;
    }

    /**
     * Calculate the absolute window start date for this event within a specific monitoring period
     */
    public function calculateAbsoluteWindowStartDate(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): ?\Carbon\Carbon
    {
        $allDates = $this->calculateAllAbsoluteWindowStartDates($monitoringStartDate, $monitoringEndDate);

        return ! empty($allDates) ? $allDates[0] : null;
    }

    /**
     * Calculate all occurrences of absolute window start dates within the monitoring period
     */
    public function calculateAllAbsoluteWindowStartDates(\Carbon\Carbon $monitoringStartDate, \Carbon\Carbon $monitoringEndDate): array
    {
        if (! $this->absolute_window_start_month) {
            return [];
        }

        $startYear = $monitoringStartDate->year;
        $endYear = $monitoringEndDate->year;
        $possibleDates = [];
        $occurrenceCount = 0;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $date = $this->calculateAbsoluteWindowStartDateForYear($year);

            if ($date && $date->between($monitoringStartDate, $monitoringEndDate)) {
                $possibleDates[] = $date;
                $occurrenceCount++;

                // Check max occurrences limit
                if ($this->max_occurrences && $occurrenceCount >= $this->max_occurrences) {
                    break;
                }
            }
        }

        return $possibleDates;
    }

    public function calculateAbsoluteWindowStartDateForYear(int $year): ?\Carbon\Carbon
    {
        if (! $this->absolute_window_start_month) {
            return null;
        }

        try {
            switch ($this->absolute_window_start_day_type) {
                case 'date':
                    if ($this->absolute_window_start_day) {
                        return Carbon::createFromDate($year, $this->absolute_window_start_month, $this->absolute_window_start_day);
                    }
                    break;

                case 'weekday':
                    if ($this->absolute_window_start_weekday !== null && $this->absolute_window_start_week_occurrence) {
                        return $this->calculateNthWeekdayOfMonth($year, $this->absolute_window_start_month, $this->absolute_window_start_weekday, $this->absolute_window_start_week_occurrence);
                    }
                    break;

                case 'relative_weekday':
                    // Handle relative weekday calculations if needed
                    break;
            }

            // Fallback: First day of the month if no specific date rules
            return Carbon::createFromDate($year, $this->absolute_window_start_month, 1);

        } catch (\Exception $e) {
            return null;
        }
    }

    public function calculateAbsoluteDateForYear(int $year): ?\Carbon\Carbon
    {
        if (! $this->absolute_month) {
            return null;
        }

        try {
            switch ($this->absolute_day_type) {
                case 'date':
                    if ($this->absolute_day) {
                        return \Carbon\Carbon::createFromDate($year, $this->absolute_month, $this->absolute_day);
                    }
                    break;

                case 'relative_weekday':
                    if ($this->absolute_weekday && $this->absolute_week_occurrence) {
                        return $this->calculateNthWeekdayOfMonth($year, $this->absolute_month, $this->absolute_weekday, $this->absolute_week_occurrence);
                    }
                    break;
            }
        } catch (\Exception $e) {
            // Invalid date (e.g., February 30th)
            return null;
        }

        return null;
    }

    private function calculateNthWeekdayOfMonth(int $year, int $month, int $weekday, int $occurrence): ?\Carbon\Carbon
    {
        // Create first day of month
        $date = \Carbon\Carbon::createFromDate($year, $month, 1);

        if ($occurrence > 0) {
            // Positive occurrence (1st, 2nd, 3rd, 4th)
            $date = $date->nthOfMonth($occurrence, $weekday);
        } else {
            // Negative occurrence (-1 = last)
            $date = $date->lastOfMonth($weekday);
        }

        return $date;
    }

    /**
     * Get the time window description for UI display
     */
    public function getTimeWindowDescription(): string
    {
        $parts = [];

        switch ($this->scheduling_type) {
            case 'absolute':
                $parts[] = $this->getAbsoluteScheduleDescription();
                break;
            case 'hybrid':
                $parts[] = 'Hybrid: '.$this->getAbsoluteScheduleDescription();
                $parts[] = 'oder '.$this->getRelativeScheduleDescription();
                break;
            default: // 'relative'
                $parts[] = $this->getRelativeScheduleDescription();
                break;
        }

        if ($this->duration_minutes) {
            $hours = floor($this->duration_minutes / 60);
            $minutes = $this->duration_minutes % 60;
            $duration = $hours > 0 ? "{$hours}h {$minutes}min" : "{$minutes}min";
            $parts[] = "Dauer: {$duration}";
        }

        if (! $this->allows_early_completion) {
            $parts[] = 'keine vorzeitige Durchführung';
        }

        return empty($parts) ? 'Jederzeit durchführbar' : implode(', ', $parts);
    }

    private function getRelativeScheduleDescription(): string
    {
        $parts = [];

        if ($this->due_after_days) {
            $parts[] = "frühestens {$this->due_after_days} Tage nach Beginn";
        }

        if ($this->due_before_days) {
            $parts[] = "spätestens {$this->due_before_days} Tage vor Ende";
        }

        return empty($parts) ? 'Flexibel während Monitoring-Periode' : implode(', ', $parts);
    }

    private function getAbsoluteScheduleDescription(): string
    {
        if (! $this->absolute_month) {
            return 'Unvollständige absolute Terminierung';
        }

        $monthNames = [
            1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
            5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
        ];

        $month = $monthNames[$this->absolute_month];
        $baseDescription = '';

        switch ($this->absolute_day_type) {
            case 'date':
                if ($this->absolute_day) {
                    $baseDescription = "{$this->absolute_day}. {$month}";
                }
                break;

            case 'relative_weekday':
                if ($this->absolute_weekday && $this->absolute_week_occurrence) {
                    $weekdays = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
                    $weekday = $weekdays[$this->absolute_weekday];

                    if ($this->absolute_week_occurrence > 0) {
                        $occurrences = [1 => '1.', 2 => '2.', 3 => '3.', 4 => '4.'];
                        $occurrence = $occurrences[$this->absolute_week_occurrence] ?? "{$this->absolute_week_occurrence}.";
                        $baseDescription = "{$occurrence} {$weekday} im {$month}";
                    } else {
                        $baseDescription = "Letzter {$weekday} im {$month}";
                    }
                }
                break;
        }

        if (! $baseDescription) {
            return "Absoluter Termin im {$month}";
        }

        // Add recurrence information
        $prefix = 'Fester Termin: ';
        if ($this->is_recurring) {
            $recurringText = 'jährlich wiederkehrend';
            if ($this->max_occurrences) {
                $recurringText .= " (max. {$this->max_occurrences}x)";
            }
            $prefix = 'Wiederkehrend: ';
            $baseDescription .= " ({$recurringText})";
        }

        return $prefix.$baseDescription;
    }
}
