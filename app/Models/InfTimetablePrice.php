<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Timetable pricing configuration (price per km).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTimetablePrice extends Model
{
    protected $table = 'inf_timetable_prices';

    protected $fillable = [
        'line_id',
        'train_type',
        'price_per_km',
        'valid_from',
        'valid_to',
    ];

    protected $casts = [
        'price_per_km' => 'decimal:4',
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
     * Find applicable price for a train type on a given line.
     * First checks for train-type-specific price, falls back to global.
     */
    public static function findForLine(int $lineId, ?string $trainType = null, ?string $date = null): ?static
    {
        $query = static::where('line_id', $lineId)->validOn($date)->orderByDesc('valid_from');

        if ($trainType) {
            $specific = (clone $query)->where('train_type', $trainType)->first();
            if ($specific) {
                return $specific;
            }
        }

        return $query->whereNull('train_type')->first();
    }
}
