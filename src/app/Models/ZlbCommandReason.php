<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * ZLB Command Reason — predefined list of reasons for section a) per Ril 436.
 * Global records have tenant_id = null; tenant records override/extend the list.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbCommandReason extends Model
{
    protected $table = 'zlb_command_reasons';

    protected $fillable = [
        'tenant_id',
        'reason_number',
        'reason_text',
        'speed_type',
        'speed_kmh',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'speed_kmh' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    // speed_type constants
    const SPEED_AUF_SICHT = 'auf_sicht';

    const SPEED_FIXED_KM = 'fixed_km';

    const SPEED_VARIABLE = 'variable';

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Returns global + tenant-specific reasons for the given tenant, ordered. */
    public function scopeForTenant(Builder $query, ?int $tenantId): Builder
    {
        return $query->where(function ($q) use ($tenantId) {
            $q->whereNull('tenant_id');
            if ($tenantId) {
                $q->orWhere('tenant_id', $tenantId);
            }
        })->orderBy('sort_order');
    }

    // ========================================
    // Helpers
    // ========================================

    /** Formatted label for select dropdowns: "Nr. 1 — Gleis kann besetzt sein" */
    public function getSelectLabelAttribute(): string
    {
        return "Nr. {$this->reason_number} — {$this->reason_text}";
    }

    public function isAufSicht(): bool
    {
        return $this->speed_type === self::SPEED_AUF_SICHT;
    }

    public function isFixedKm(): bool
    {
        return $this->speed_type === self::SPEED_FIXED_KM;
    }

    public function isVariable(): bool
    {
        return $this->speed_type === self::SPEED_VARIABLE;
    }
}
