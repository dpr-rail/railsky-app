<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Travel time templates between operational points.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTravelTime extends Model
{
    protected $table = 'inf_travel_times';

    protected $fillable = [
        'line_id',
        'from_element_id',
        'to_element_id',
        'travel_time_minutes',
        'travel_time_freight_minutes',
        'valid_from',
        'valid_to',
    ];

    protected $casts = [
        'travel_time_minutes' => 'integer',
        'travel_time_freight_minutes' => 'integer',
        'valid_from' => 'date',
        'valid_to' => 'date',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function fromElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'from_element_id');
    }

    public function toElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'to_element_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeValidOn($query, $date = null)
    {
        $date ??= today();

        return $query->where('valid_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date));
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Find travel time between two elements for a given date.
     */
    public static function findBetween(int $fromElementId, int $toElementId, ?string $date = null): ?static
    {
        return static::where('from_element_id', $fromElementId)
            ->where('to_element_id', $toElementId)
            ->validOn($date)
            ->first();
    }
}
