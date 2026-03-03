<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A computed GLM threshold violation section.
 *
 * Generated from consecutive measurement rows that violate a sensor threshold.
 * Not a formal infrastructure defect — use promote() to create an InfDefect.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmSection extends Model
{
    protected $table = 'inf_glm_sections';

    protected $fillable = [
        'measurement_id',
        'sensor_code',
        'sensor_name',
        'sensor_unit',
        'severity',
        'km_from',
        'km_to',
        'section_length_m',
        'value_min',
        'value_max',
        'gps_lat',
        'gps_lng',
        'inf_defect_id',
    ];

    protected $casts = [
        'km_from' => 'decimal:3',
        'km_to' => 'decimal:3',
        'section_length_m' => 'decimal:1',
        'value_min' => 'decimal:4',
        'value_max' => 'decimal:4',
        'gps_lat' => 'decimal:7',
        'gps_lng' => 'decimal:7',
    ];

    // -----------------------------------------------------------------------

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(InfGlmMeasurement::class, 'measurement_id');
    }

    public function defect(): BelongsTo
    {
        return $this->belongsTo(InfDefect::class, 'inf_defect_id');
    }

    // -----------------------------------------------------------------------

    public function isPromoted(): bool
    {
        return $this->inf_defect_id !== null;
    }
}
