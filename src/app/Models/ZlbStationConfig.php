<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * ZLB Station Config — defines a Zuglaufstelle within a Zugleitstrecke.
 * Controls staffing status, section operation mode and Ril 408 interface.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbStationConfig extends Model
{
    protected $table = 'zlb_station_configs';

    protected $fillable = [
        'zlb_configuration_id',
        'inf_element_id',
        'sort_order',
        'is_staffed',
        'section_operation_mode_to_next',
        'has_ril408_interface',
        'is_start_station',
        'is_end_station',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_staffed' => 'boolean',
        'has_ril408_interface' => 'boolean',
        'is_start_station' => 'boolean',
        'is_end_station' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(ZlbConfiguration::class, 'zlb_configuration_id');
    }

    public function infElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'inf_element_id');
    }

    public function entryMessages(): HasMany
    {
        return $this->hasMany(ZlbEntryMessage::class, 'zlb_station_config_id');
    }

    public function ril408Entries(): HasMany
    {
        return $this->hasMany(ZlbEntryRil408::class, 'zlb_station_config_id');
    }

    public function locationMessages(): HasMany
    {
        return $this->hasMany(ZlbStationLocationMessage::class, 'zlb_station_config_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    // ========================================
    // Scopes
    // ========================================

    /** Sections operated under Zugleitbetrieb (Ril 436) */
    public function scopeZlbMode($query)
    {
        return $query->where('section_operation_mode_to_next', 'zlb');
    }

    /** Sections operated under Zugmeldebetrieb (Ril 408) */
    public function scopeZmbMode($query)
    {
        return $query->where('section_operation_mode_to_next', 'zmb');
    }

    // ========================================
    // Helpers
    // ========================================

    public function getStationNameAttribute(): string
    {
        return $this->infElement?->name ?? "Station #{$this->id}";
    }

    public function isZlbSection(): bool
    {
        return $this->section_operation_mode_to_next === 'zlb';
    }

    public function isZmbSection(): bool
    {
        return $this->section_operation_mode_to_next === 'zmb';
    }

    /** Left Ril 408 columns appear for the start station */
    public function hasLeftRil408Columns(): bool
    {
        return $this->is_start_station && $this->has_ril408_interface;
    }

    /** Right Ril 408 columns appear for the end station */
    public function hasRightRil408Columns(): bool
    {
        return $this->is_end_station && $this->has_ril408_interface;
    }

    /**
     * Returns InfElement children that are tracks (element type code = 'track').
     * Used for multi-track station display in the Zugmeldebuch.
     */
    public function getTracks(): Collection
    {
        if (! $this->infElement) {
            return collect();
        }

        return InfElement::where('parent_id', $this->infElement->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'track'))
            ->orderBy('code')
            ->get();
    }
}
