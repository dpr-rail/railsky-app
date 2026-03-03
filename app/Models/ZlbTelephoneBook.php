<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ZLB Telephone Book — Fernsprechbuch (Vordruck 436.0001V02).
 * One book per station per day, maintained by the öBfFdl.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbTelephoneBook extends Model
{
    protected $table = 'zlb_telephone_books';

    protected $fillable = [
        'tenant_id',
        'zlb_configuration_id',
        'zlb_station_config_id',
        'date',
        'obffdl_user_id',
        'started_at',
        'closed_at',
    ];

    protected $casts = [
        'date' => 'date',
        'started_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(ZlbConfiguration::class, 'zlb_configuration_id');
    }

    public function stationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'zlb_station_config_id');
    }

    public function obffdl(): BelongsTo
    {
        return $this->belongsTo(User::class, 'obffdl_user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ZlbTelephoneEntry::class, 'zlb_telephone_book_id')->orderBy('sequence_number');
    }

    // ========================================
    // Helpers
    // ========================================

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function getNextSequenceNumber(): int
    {
        return ($this->entries()->max('sequence_number') ?? 0) + 1;
    }
}
