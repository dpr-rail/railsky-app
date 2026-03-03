<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * GLM Measurement Row — One data point within a measurement file.
 *
 * Contains the corrected km position, optional GPS coordinates and
 * all sensor values as a JSONB map {sensor_code: float_value, ...}.
 *
 * Rows are immutable after import — no updated_at, no soft-delete.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmMeasurementRow extends Model
{
    protected $table = 'inf_glm_measurement_rows';

    /**
     * No updated_at column — rows are write-once.
     */
    public $timestamps = false;

    protected $fillable = [
        'measurement_file_id',
        'row_number',
        'distance',
        'distance_raw',
        'gps_lat',
        'gps_lng',
        'values',
        'event_label',
        'event_comment',
        'event_status',
        'created_at',
    ];

    protected $casts = [
        'row_number' => 'integer',
        'distance' => 'decimal:3',
        'distance_raw' => 'decimal:3',
        'gps_lat' => 'decimal:7',
        'gps_lng' => 'decimal:7',
        'values' => 'array',
        'created_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function measurementFile(): BelongsTo
    {
        return $this->belongsTo(InfGlmMeasurementFile::class, 'measurement_file_id');
    }

    // ========================================
    // Helper methods
    // ========================================

    /**
     * Get a specific sensor value by code.
     */
    public function getSensorValue(string $sensorCode): ?float
    {
        $val = $this->values[$sensorCode] ?? null;

        return $val !== null ? (float) $val : null;
    }
}
