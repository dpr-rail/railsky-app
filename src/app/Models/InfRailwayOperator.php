<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Railway operators (EVU-Kunden) for timetable management.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfRailwayOperator extends Model
{
    use SoftDeletes;

    protected $table = 'inf_railway_operators';

    protected $fillable = [
        'name',
        'short_code',
        'address',
        'contact_person',
        'email',
        'phone',
        'license_number',
        'notes',
        'is_active',
        'trassenflix_company_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function trainPaths(): HasMany
    {
        return $this->hasMany(InfTrainPath::class, 'railway_operator_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(InfTrainPathOrder::class, 'railway_operator_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ========================================
    // Helpers
    // ========================================

    public function getDisplayNameAttribute(): string
    {
        return $this->short_code
            ? "{$this->short_code} – {$this->name}"
            : $this->name;
    }
}
