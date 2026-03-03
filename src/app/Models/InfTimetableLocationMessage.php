<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Default ZLM type templates per operational point and direction.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTimetableLocationMessage extends Model
{
    protected $table = 'inf_timetable_location_messages';

    const DIRECTION_ASCENDING = 'ascending';

    const DIRECTION_DESCENDING = 'descending';

    const DIRECTION_BOTH = 'both';

    protected $fillable = [
        'element_id',
        'zuglaufmeldung_type_id',
        'direction',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function zuglaufmeldungType(): BelongsTo
    {
        return $this->belongsTo(InfZuglaufmeldungType::class, 'zuglaufmeldung_type_id');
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
        return $query->where(function ($q) use ($direction) {
            $q->where('direction', $direction)
                ->orWhere('direction', self::DIRECTION_BOTH);
        });
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Find the default ZLM type for a given element and direction.
     */
    public static function findDefault(int $elementId, string $direction): ?InfZuglaufmeldungType
    {
        $message = static::where('element_id', $elementId)
            ->active()
            ->forDirection($direction)
            ->orderBy('sort_order')
            ->with('zuglaufmeldungType')
            ->first();

        return $message?->zuglaufmeldungType;
    }
}
