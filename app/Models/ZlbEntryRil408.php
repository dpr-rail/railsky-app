<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Entry Ril 408 — Ril 408 interface columns for border stations.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbEntryRil408 extends Model
{
    protected $table = 'zlb_entry_ril408';

    public $timestamps = false;

    protected $fillable = [
        'zlb_entry_id',
        'zlb_station_config_id',
        'side',
        'annahme_h',
        'annahme_m',
        'gemeldete_abfahrt_h',
        'gemeldete_abfahrt_m',
        'abfahrt_h',
        'abfahrt_m',
        'rueckmeldung_h',
        'rueckmeldung_m',
    ];

    protected $casts = [
        'annahme_h' => 'integer',
        'annahme_m' => 'integer',
        'gemeldete_abfahrt_h' => 'integer',
        'gemeldete_abfahrt_m' => 'integer',
        'abfahrt_h' => 'integer',
        'abfahrt_m' => 'integer',
        'rueckmeldung_h' => 'integer',
        'rueckmeldung_m' => 'integer',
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

    // ========================================
    // Helpers
    // ========================================

    public function isLeft(): bool
    {
        return $this->side === 'left';
    }

    public function isRight(): bool
    {
        return $this->side === 'right';
    }

    public function getFormattedAnnahmeAttribute(): string
    {
        return $this->annahme_h !== null
            ? sprintf('%02d:%02d', $this->annahme_h, $this->annahme_m ?? 0)
            : '--:--';
    }

    public function getFormattedRueckmeldungAttribute(): string
    {
        return $this->rueckmeldung_h !== null
            ? sprintf('%02d:%02d', $this->rueckmeldung_h, $this->rueckmeldung_m ?? 0)
            : '--:--';
    }
}
