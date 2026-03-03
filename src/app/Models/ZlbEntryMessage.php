<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Entry Message — Individual Zuglaufmeldung per station per train entry.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbEntryMessage extends Model
{
    protected $table = 'zlb_entry_messages';

    public $timestamps = false;

    protected $fillable = [
        'zlb_entry_id',
        'zlb_station_config_id',
        'message_type',
        'track_code',
        'time_hour',
        'time_minute',
        'recorded_by_user_id',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'time_hour' => 'integer',
        'time_minute' => 'integer',
        'created_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ZlbEntry::class, 'zlb_entry_id');
    }

    public function stationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'zlb_station_config_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    // ========================================
    // Helpers
    // ========================================

    public function getFormattedTimeAttribute(): string
    {
        if ($this->time_hour === null || $this->time_minute === null) {
            return '--:--';
        }

        return sprintf('%02d:%02d', $this->time_hour, $this->time_minute);
    }

    public function isFahrerlaubnis(): bool
    {
        return $this->message_type === 'Fe';
    }

    public function isAnkunft(): bool
    {
        return $this->message_type === 'Ak';
    }
}
