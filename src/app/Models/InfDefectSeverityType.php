<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Infrastructure Defect Severity Type Model
 *
 * Tenant-configurable severity levels for defects.
 * Replaces the hardcoded critical/major/minor constants.
 *
 * Module: Infrastructure
 */
class InfDefectSeverityType extends Model
{
    protected $table = 'inf_defect_severity_types';

    protected $fillable = [
        'code',
        'label',
        'color',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // ========================================
    // Relationships
    // ========================================

    public function defects(): HasMany
    {
        return $this->hasMany(InfDefect::class, 'severity', 'code');
    }

    // ========================================
    // Helper
    // ========================================

    /**
     * Returns options array [code => label] for Filament Select fields.
     */
    public static function toSelectOptions(): array
    {
        return static::active()
            ->pluck('label', 'code')
            ->toArray();
    }
}
