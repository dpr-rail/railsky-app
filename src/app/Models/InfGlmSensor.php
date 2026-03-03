<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * GLM Sensor — One measurement channel in an import model.
 *
 * Each sensor maps to a column index in the CSV file and has
 * a set of threshold bands for quality assessment.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmSensor extends Model
{
    use HasFactory;

    protected $table = 'inf_glm_sensors';

    protected $fillable = [
        'import_model_id',
        'code',
        'name',
        'unit',
        'column_index',
        'sort_order',
        'chart_group',
        'scale_divisor',
        'display_negate',
        'default_visible',
        'include_in_defect_analysis',
        'display_min',
        'display_max',
    ];

    protected $casts = [
        'column_index' => 'integer',
        'sort_order' => 'integer',
        'scale_divisor' => 'float',
        'display_negate' => 'boolean',
        'default_visible' => 'boolean',
        'include_in_defect_analysis' => 'boolean',
        'display_min' => 'float',
        'display_max' => 'float',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function importModel(): BelongsTo
    {
        return $this->belongsTo(InfGlmImportModel::class, 'import_model_id');
    }

    public function thresholds(): HasMany
    {
        return $this->hasMany(InfGlmSensorThreshold::class, 'sensor_id')
            ->orderBy('sort_order');
    }

    // ========================================
    // Helper methods
    // ========================================

    /**
     * Find the matching threshold band for a given sensor value.
     * Returns null if value falls in the 'ok' band (no threshold violation).
     */
    public function getThresholdForValue(float $value): ?InfGlmSensorThreshold
    {
        foreach ($this->thresholds as $threshold) {
            if ($threshold->matches($value)) {
                return $threshold;
            }
        }

        return null;
    }
}
