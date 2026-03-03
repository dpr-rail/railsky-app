<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ZLB Station Location Message — predefined free-text messages per Zuglaufstelle.
 * Tenant admin configures these; user selects one to pre-fill section f) Freitext.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbStationLocationMessage extends Model
{
    protected $table = 'zlb_station_location_messages';

    protected $fillable = [
        'tenant_id',
        'zlb_station_config_id',
        'message_text',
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

    public function stationConfig(): BelongsTo
    {
        return $this->belongsTo(ZlbStationConfig::class, 'zlb_station_config_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
