<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Line sections (Streckenabschnitte) with single/double track configuration.
 * Also serves as the basis for section key coverage definitions.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfLineSection extends Model
{
    protected $table = 'inf_line_sections';

    protected $fillable = [
        'line_id',
        'from_element_id',
        'to_element_id',
        'is_single_track',
        'length_km',
        'sort_order',
    ];

    protected $casts = [
        'is_single_track' => 'boolean',
        'length_km' => 'decimal:3',
        'sort_order' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function fromElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'from_element_id');
    }

    public function toElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'to_element_id');
    }

    public function keyCoverages(): HasMany
    {
        return $this->hasMany(InfSectionKeyCoverage::class, 'line_section_id');
    }

    public function sectionKeys(): BelongsToMany
    {
        return $this->belongsToMany(InfSectionKey::class, 'inf_section_key_coverages', 'line_section_id', 'section_key_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeSingleTrack($query)
    {
        return $query->where('is_single_track', true);
    }

    public function scopeForLine($query, int $lineId)
    {
        return $query->where('line_id', $lineId)->orderBy('sort_order');
    }

    // ========================================
    // Helpers
    // ========================================

    public function getDisplayNameAttribute(): string
    {
        $from = $this->fromElement?->name ?? '?';
        $to = $this->toElement?->name ?? '?';

        return "{$from} → {$to}";
    }
}
