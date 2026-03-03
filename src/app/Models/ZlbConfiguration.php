<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * ZLB Configuration — defines a Zugleitstrecke (train control section).
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbConfiguration extends Model
{
    protected $table = 'zlb_configurations';

    protected $fillable = [
        'tenant_id',
        'inf_line_id',
        'name',
        'zugleiter_standort',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function infLine(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'inf_line_id');
    }

    public function stationConfigs(): HasMany
    {
        return $this->hasMany(ZlbStationConfig::class, 'zlb_configuration_id')->orderBy('sort_order');
    }

    public function books(): HasMany
    {
        return $this->hasMany(ZlbBook::class, 'zlb_configuration_id');
    }

    public function telephoneBooks(): HasMany
    {
        return $this->hasMany(ZlbTelephoneBook::class, 'zlb_configuration_id');
    }

    public function stationLocationMessages(): HasManyThrough
    {
        return $this->hasManyThrough(
            ZlbStationLocationMessage::class,
            ZlbStationConfig::class,
            'zlb_configuration_id',  // FK on zlb_station_configs
            'zlb_station_config_id', // FK on zlb_station_location_messages
        );
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ========================================
    // Helpers
    // ========================================

    public function getDisplayNameAttribute(): string
    {
        return $this->name.($this->zugleiter_standort ? " ({$this->zugleiter_standort})" : '');
    }

    public function getTodaysBook(): ?ZlbBook
    {
        return $this->books()->where('date', today())->first();
    }

    public function getOrCreateTodaysBook(int $zugleiterUserId): ZlbBook
    {
        return $this->books()->firstOrCreate(
            ['date' => today()],
            [
                'tenant_id' => $this->tenant_id,
                'zugleiter_user_id' => $zugleiterUserId,
                'started_at' => now(),
                'status' => 'open',
            ]
        );
    }
}
