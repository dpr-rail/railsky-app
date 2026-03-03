<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Default stop type and platform per operational point and direction.
 * Used to pre-fill train path stops when calculating a route.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTimetableStopDefault extends Model
{
    protected $table = 'inf_timetable_stop_defaults';

    const DIRECTION_ASCENDING = 'ascending';

    const DIRECTION_DESCENDING = 'descending';

    const DIRECTION_BOTH = 'both';

    protected $fillable = [
        'line_id',
        'element_id',
        'direction',
        'stop_type_id',
        'default_platform',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function stopType(): BelongsTo
    {
        return $this->belongsTo(InfStopType::class, 'stop_type_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForDirection($query, string $direction)
    {
        return $query->whereIn('direction', [$direction, self::DIRECTION_BOTH]);
    }
}
