<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Inspection Event Model
 *
 * Defines inspection types/checklists within an inspection cycle.
 * Each event has a time window defined by window_start_month and
 * window_end_month (months from cycle start) during which the
 * inspection may be performed.
 *
 * Module: Infrastructure
 */
class InfInspectionEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_inspection_events';

    protected $fillable = [
        'inspection_cycle_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'is_mandatory',
        'evaluation_criteria',
        'instructions',
        'required_documentation',
        'duration_minutes',
        'sort_order',
        'window_start_month',
        'window_end_month',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'evaluation_criteria' => 'array',
        'required_documentation' => 'array',
        'duration_minutes' => 'integer',
        'sort_order' => 'integer',
        'window_start_month' => 'integer',
        'window_end_month' => 'integer',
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
    // Relationships
    // ========================================

    public function inspectionCycle(): BelongsTo
    {
        return $this->belongsTo(InfInspectionCycle::class, 'inspection_cycle_id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(InfInspectionExecution::class, 'inspection_event_id');
    }

    public function checklistItems(): BelongsToMany
    {
        return $this->belongsToMany(
            InfInspectionChecklistItem::class,
            'inf_checklist_item_inspection_events',
            'inspection_event_id',
            'checklist_item_id'
        );
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    // ========================================
    // Accessors
    // ========================================

    /**
     * Get the window duration in months.
     */
    public function getWindowDurationMonthsAttribute(): int
    {
        return $this->window_end_month - $this->window_start_month;
    }

    /**
     * Get a display string for the window (e.g. "Mon. 0–6").
     */
    public function getWindowDisplayAttribute(): string
    {
        return "Mon. {$this->window_start_month}–{$this->window_end_month}";
    }
}
