<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * GLM Import Model — Configuration for parsing a measurement file format.
 *
 * Defines column mapping, separator chars, and sensor channel definitions
 * for a specific measuring coach / export format.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmImportModel extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_glm_import_models';

    protected $fillable = [
        'name',
        'description',
        'separator',
        'decimal_separator',
        'header_rows_skip',
        'distance_column_index',
        'distance_unit',
        'gps_lat_column_index',
        'gps_lng_column_index',
        'gps_combined_column_index',
        'gps_format',
        'file_encoding',
        'ereignis_column_index',
        'kommentar_column_index',
        'status_column_index',
        'is_active',
    ];

    protected $casts = [
        'header_rows_skip' => 'integer',
        'distance_column_index' => 'integer',
        'gps_lat_column_index' => 'integer',
        'gps_lng_column_index' => 'integer',
        'gps_combined_column_index' => 'integer',
        'ereignis_column_index' => 'integer',
        'kommentar_column_index' => 'integer',
        'status_column_index' => 'integer',
        'is_active' => 'boolean',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function sensors(): HasMany
    {
        return $this->hasMany(InfGlmSensor::class, 'import_model_id')
            ->orderBy('sort_order');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(InfGlmMeasurement::class, 'import_model_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ========================================
    // Accessors
    // ========================================

    public function getSensorsCountAttribute(): int
    {
        return $this->sensors()->count();
    }
}
