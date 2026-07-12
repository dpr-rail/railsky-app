<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Inspection Checklist Item Model
 *
 * Represents a single check point or measurement within a checklist.
 *
 * Module: Infrastructure
 */
class InfInspectionChecklistItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_inspection_checklist_items';

    const TYPE_CHECK = 'check';

    const TYPE_MEASUREMENT = 'measurement';

    protected $fillable = [
        'checklist_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'item_type',
        'sort_order',
        'is_required',
        'allows_comment',
        'allows_photo',
        'allows_document',
        'unit',
        'unit_label',
        'decimal_places',
        'sr100_lower',
        'sr100_upper',
        'srlim_lower',
        'srlim_upper',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'allows_comment' => 'boolean',
        'allows_photo' => 'boolean',
        'allows_document' => 'boolean',
        'decimal_places' => 'integer',
        'sort_order' => 'integer',
        'sr100_lower' => 'decimal:4',
        'sr100_upper' => 'decimal:4',
        'srlim_lower' => 'decimal:4',
        'srlim_upper' => 'decimal:4',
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

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(InfInspectionChecklist::class, 'checklist_id');
    }

    public function inspectionEvents(): BelongsToMany
    {
        return $this->belongsToMany(
            InfInspectionEvent::class,
            'inf_checklist_item_inspection_events',
            'checklist_item_id',
            'inspection_event_id'
        );
    }

    public function results(): HasMany
    {
        return $this->hasMany(InfInspectionChecklistResult::class, 'checklist_item_id');
    }

    public function scopeForEvent($query, int $eventId)
    {
        return $query->where(function ($q) use ($eventId) {
            $q->whereHas('inspectionEvents', fn ($eq) => $eq->where('inf_inspection_events.id', $eventId))
                ->orWhereDoesntHave('inspectionEvents');
        });
    }

    public function computeMeasurementStatus(float $value): string
    {
        if ($this->srlim_lower !== null && $value < (float) $this->srlim_lower) {
            return 'srlim';
        }
        if ($this->srlim_upper !== null && $value > (float) $this->srlim_upper) {
            return 'srlim';
        }
        if ($this->sr100_lower !== null && $value < (float) $this->sr100_lower) {
            return 'sr100';
        }
        if ($this->sr100_upper !== null && $value > (float) $this->sr100_upper) {
            return 'sr100';
        }

        return 'ok';
    }
}
