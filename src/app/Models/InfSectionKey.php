<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Track section keys (Streckenschlüssel) with home stations.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfSectionKey extends Model
{
    protected $table = 'inf_section_keys';

    protected $fillable = [
        'line_id',
        'code',
        'name',
        'home_station_element_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function homeStation(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'home_station_element_id');
    }

    public function keyCoverages(): HasMany
    {
        return $this->hasMany(InfSectionKeyCoverage::class, 'section_key_id');
    }

    public function lineSections(): BelongsToMany
    {
        return $this->belongsToMany(InfLineSection::class, 'inf_section_key_coverages', 'section_key_id', 'line_section_id');
    }

    public function stopKeys(): HasMany
    {
        return $this->hasMany(InfTrainPathStopKey::class, 'section_key_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForLine($query, int $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    // ========================================
    // Helpers
    // ========================================

    public function getDisplayNameAttribute(): string
    {
        return "{$this->code} – {$this->name}";
    }

    /**
     * Check if this key covers the given line section.
     */
    public function coversSection(int $lineSectionId): bool
    {
        return $this->lineSections()->where('inf_line_sections.id', $lineSectionId)->exists();
    }
}
