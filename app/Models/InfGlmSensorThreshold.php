<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * GLM Sensor Threshold — A threshold band for a sensor channel.
 *
 * Defines a labeled severity range with optional min/max value bounds.
 * Bands with severity 'ok' are considered within specification.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmSensorThreshold extends Model
{
    use HasFactory;

    protected $table = 'inf_glm_sensor_thresholds';

    // Severity constants
    const SEVERITY_OK = 'ok';

    const SEVERITY_WARNING = 'warning';

    const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'sensor_id',
        'label',
        'color',
        'severity',
        'min_value',
        'max_value',
        'sort_order',
    ];

    protected $casts = [
        'min_value' => 'decimal:4',
        'max_value' => 'decimal:4',
        'sort_order' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function sensor(): BelongsTo
    {
        return $this->belongsTo(InfGlmSensor::class, 'sensor_id');
    }

    // ========================================
    // Helper methods
    // ========================================

    /**
     * Check if a given float value falls within this threshold band.
     * An open-ended band (min_value or max_value null) covers that direction infinitely.
     */
    public function matches(float $value): bool
    {
        $aboveMin = $this->min_value === null || $value >= (float) $this->min_value;
        $belowMax = $this->max_value === null || $value <= (float) $this->max_value;

        return $aboveMin && $belowMax;
    }

    /**
     * Whether this threshold represents a defect (not ok).
     */
    public function isViolation(): bool
    {
        return $this->severity !== self::SEVERITY_OK;
    }
}
