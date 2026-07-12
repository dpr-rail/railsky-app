<?php

namespace App\Models;

use App\Services\InfInspectionGeneratorService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Inspection Cycle Model
 *
 * Defines recurring inspection cycles for element types.
 * Each cycle has a fixed duration (cycle_duration_months) and contains
 * ordered events, each with a time window (window_start_month to
 * window_end_month from cycle start).
 *
 * Module: Infrastructure
 */
class InfInspectionCycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_inspection_cycles';

    protected $fillable = [
        'element_type_id',
        'line_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'cycle_duration_months',
        'warning_days_before',
        'is_active',
    ];

    protected $casts = [
        'cycle_duration_months' => 'integer',
        'warning_days_before' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }

    // ========================================
    // Boot
    // ========================================

    protected static function booted(): void
    {
        static::created(function (InfInspectionCycle $cycle) {
            if ($cycle->is_active) {
                app(InfInspectionGeneratorService::class)->generateForCycle($cycle);
            }
        });
    }

    // ========================================
    // Relationships
    // ========================================

    public function elementType(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'element_type_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(InfInspectionEvent::class, 'inspection_cycle_id')->orderBy('sort_order');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(InfInspectionExecution::class, 'inspection_cycle_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForElementType($query, int $elementTypeId)
    {
        return $query->where('element_type_id', $elementTypeId);
    }

    public function scopeForLine($query, int $lineId)
    {
        return $query->where(function ($q) use ($lineId) {
            $q->where('line_id', $lineId)->orWhereNull('line_id');
        });
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Get the total cycle duration in months.
     */
    public function getTotalCycleDurationMonths(): int
    {
        return $this->cycle_duration_months;
    }

    /**
     * Determine the cycle start date for a specific element.
     *
     * Logic:
     * - If no executions exist → cycle starts now
     * - If all events of the current cycle are completed → new cycle starts
     *   at old cycle_start + cycle_duration_months
     * - If current cycle is in progress → return the existing cycle start
     *
     * The cycle start is derived from the earliest window_start_date of the
     * current (or most recent) cycle iteration for this element.
     */
    public function getCycleStartForElement(InfElement $element): Carbon
    {
        // Find the most recent execution for this element+cycle
        $latestExecution = InfInspectionExecution::where('element_id', $element->id)
            ->where('inspection_cycle_id', $this->id)
            ->orderByDesc('window_start_date')
            ->first();

        if (! $latestExecution || ! $latestExecution->window_start_date) {
            // No executions yet - check for legacy executions with only planned_date
            $legacyExecution = InfInspectionExecution::where('element_id', $element->id)
                ->where('inspection_cycle_id', $this->id)
                ->whereNotNull('planned_date')
                ->orderByDesc('planned_date')
                ->first();

            if ($legacyExecution) {
                return $legacyExecution->planned_date->copy();
            }

            return now()->startOfDay();
        }

        // Determine the cycle start from the earliest window_start_date of this iteration
        // The cycle start = window_start_date of the event with window_start_month = 0
        // Or approximate: latest window_start_date - that event's window_start_month in months
        $event = $latestExecution->inspectionEvent;
        if ($event) {
            $cycleStart = $latestExecution->window_start_date
                ->copy()
                ->subMonths($event->window_start_month);
        } else {
            $cycleStart = $latestExecution->window_start_date->copy();
        }

        // Check if all events of this cycle iteration are completed
        $totalEvents = $this->events()->count();
        $completedInCycle = InfInspectionExecution::where('element_id', $element->id)
            ->where('inspection_cycle_id', $this->id)
            ->where('status', InfInspectionExecution::STATUS_COMPLETED)
            ->where('window_start_date', '>=', $cycleStart->toDateString())
            ->count();

        if ($completedInCycle >= $totalEvents && $totalEvents > 0) {
            // All events completed - start a new cycle
            return $cycleStart->addMonths($this->cycle_duration_months);
        }

        return $cycleStart;
    }

    /**
     * Get all events that need executions generated for a specific element.
     *
     * Returns events that don't yet have an open (scheduled/in_progress)
     * execution for the current cycle iteration.
     *
     * @return array<array{event: InfInspectionEvent, window_start_date: Carbon, window_end_date: Carbon, planned_date: Carbon}>
     */
    public function getPendingEventsForElement(InfElement $element): array
    {
        $cycleStart = $this->getCycleStartForElement($element);
        $events = $this->events;
        $pending = [];

        foreach ($events as $event) {
            $windowStart = $cycleStart->copy()->addMonths($event->window_start_month);
            $windowEnd = $cycleStart->copy()->addMonths($event->window_end_month);
            $plannedDate = $windowStart->copy()->addDays(
                (int) $windowStart->diffInDays($windowEnd) / 2
            );

            // Check if there's already an execution for this event in this cycle iteration
            $hasExecution = InfInspectionExecution::where('element_id', $element->id)
                ->where('inspection_event_id', $event->id)
                ->where('inspection_cycle_id', $this->id)
                ->where('window_start_date', $windowStart->toDateString())
                ->exists();

            if (! $hasExecution) {
                $pending[] = [
                    'event' => $event,
                    'window_start_date' => $windowStart,
                    'window_end_date' => $windowEnd,
                    'planned_date' => $plannedDate,
                ];
            }
        }

        return $pending;
    }

    /**
     * Check if an element is due for any inspection (window_end within warning days).
     */
    public function isElementDue(InfElement $element): bool
    {
        $pending = $this->getPendingEventsForElement($element);

        foreach ($pending as $item) {
            if ($item['window_end_date']->lessThanOrEqualTo(now()->addDays($this->warning_days_before))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if an element is overdue for any inspection (window_end passed).
     */
    public function isElementOverdue(InfElement $element): bool
    {
        $pending = $this->getPendingEventsForElement($element);

        foreach ($pending as $item) {
            if ($item['window_end_date']->isPast()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all operational elements that belong to this cycle's element type (and optionally line).
     */
    public function getTargetElements()
    {
        $query = InfElement::operational()
            ->ofType($this->element_type_id);

        if ($this->line_id) {
            $query->onLine($this->line_id);
        }

        return $query->get();
    }
}
