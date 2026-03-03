<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stops for a train path (ordered).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfTrainPathStop extends Model
{
    protected $table = 'inf_train_path_stops';

    protected $fillable = [
        'train_path_id',
        'element_id',
        'track_element_id',
        'sort_order',
        'arrival_time',
        'departure_time',
        'stop_type_id',
        'km_position',
        'platform',
        'vor_trapeztafel',
        'zuglaufmeldung_type_id',
        'zlm_text',
        'schluessel_umlauf',
        'bemerkung',
        'notes',
        'runtime_from_prev_minutes',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'km_position' => 'decimal:3',
        'vor_trapeztafel' => 'boolean',
        'runtime_from_prev_minutes' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function trainPath(): BelongsTo
    {
        return $this->belongsTo(InfTrainPath::class, 'train_path_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function trackElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'track_element_id');
    }

    public function stopType(): BelongsTo
    {
        return $this->belongsTo(InfStopType::class, 'stop_type_id');
    }

    public function zuglaufmeldungType(): BelongsTo
    {
        return $this->belongsTo(InfZuglaufmeldungType::class, 'zuglaufmeldung_type_id');
    }

    public function stopKeys(): HasMany
    {
        return $this->hasMany(InfTrainPathStopKey::class, 'train_path_stop_id');
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Get dwell time in minutes (arrival to departure).
     */
    public function getDwellTimeMinutes(): ?int
    {
        if (! $this->arrival_time || ! $this->departure_time) {
            return null;
        }

        $arr = \Carbon\Carbon::createFromTimeString($this->arrival_time);
        $dep = \Carbon\Carbon::createFromTimeString($this->departure_time);

        return max(0, $dep->diffInMinutes($arr, false) * -1 + $dep->diffInMinutes($arr));
    }

    /**
     * Get departure time as minutes since 04:00 (for Bildfahrplan Y-axis).
     */
    public function getDepartureMinutesSince0400(): ?int
    {
        $time = $this->departure_time ?? $this->arrival_time;
        if (! $time) {
            return null;
        }

        $t = \Carbon\Carbon::createFromTimeString($time);
        $base = \Carbon\Carbon::createFromTime(4, 0, 0);

        $minutes = $t->diffInMinutes($base, false);

        // Handle overnight (before 04:00 = next day)
        return $minutes < 0 ? $minutes + 1440 : $minutes;
    }

    /**
     * Get arrival time as minutes since 04:00.
     */
    public function getArrivalMinutesSince0400(): ?int
    {
        if (! $this->arrival_time) {
            return null;
        }

        $t = \Carbon\Carbon::createFromTimeString($this->arrival_time);
        $base = \Carbon\Carbon::createFromTime(4, 0, 0);

        $minutes = $t->diffInMinutes($base, false);

        return $minutes < 0 ? $minutes + 1440 : $minutes;
    }
}
