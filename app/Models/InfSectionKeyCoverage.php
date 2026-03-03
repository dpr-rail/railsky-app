<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Coverage mapping: which section key covers which line sections.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfSectionKeyCoverage extends Model
{
    protected $table = 'inf_section_key_coverages';

    protected $fillable = [
        'section_key_id',
        'line_section_id',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function sectionKey(): BelongsTo
    {
        return $this->belongsTo(InfSectionKey::class, 'section_key_id');
    }

    public function lineSection(): BelongsTo
    {
        return $this->belongsTo(InfLineSection::class, 'line_section_id');
    }
}
