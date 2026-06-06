<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLM-Typ-Codes (tenant-configurable Zuglaufmeldungs codes).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfZuglaufmeldungType extends Model
{
    protected $table = 'inf_zuglaufmeldung_types';

    protected $fillable = [
        'code',
        'zmb_code',
        'label',
        'use_for_regular',
        'use_for_crossing',
        'use_for_overtaking',
        'sort_order',
        'is_active',
        'is_station_release',
    ];

    protected $casts = [
        'use_for_regular' => 'boolean',
        'use_for_crossing' => 'boolean',
        'use_for_overtaking' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_station_release' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function locationMessages(): HasMany
    {
        return $this->hasMany(InfTimetableLocationMessage::class, 'zuglaufmeldung_type_id');
    }

    public function trainPathStops(): HasMany
    {
        return $this->hasMany(InfTrainPathStop::class, 'zuglaufmeldung_type_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Only types that have a Zugmeldebuch short code */
    public function scopeForZmb($query)
    {
        return $query->whereNotNull('zmb_code')->where('is_active', true);
    }

    public function scopeForCrossing($query)
    {
        return $query->where('use_for_crossing', true)->where('is_active', true);
    }

    public function scopeForOvertaking($query)
    {
        return $query->where('use_for_overtaking', true)->where('is_active', true);
    }

    public function scopeForRegular($query)
    {
        return $query->where('use_for_regular', true)->where('is_active', true);
    }

    // ========================================
    // Helpers
    // ========================================

    public static function toSelectOptions(): array
    {
        return static::active()
            ->orderBy('sort_order')
            ->pluck('label', 'id')
            ->toArray();
    }
}
