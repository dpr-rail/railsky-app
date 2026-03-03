<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * GLM Measurement File — One .dat file within a measurement campaign.
 *
 * Holds file-specific metadata such as the original file path, stationierung
 * correction parameters, km range after import, and row count.
 * Multiple files can belong to one InfGlmMeasurement (campaign).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmMeasurementFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_glm_measurement_files';

    // Status constants mirror those on InfGlmMeasurement
    const STATUS_PENDING = 'pending';

    const STATUS_IMPORTING = 'importing';

    const STATUS_COMPLETED = 'completed';

    const STATUS_ERROR = 'error';

    protected $fillable = [
        'measurement_id',
        'import_model_id',
        'file_name',
        'file_path',
        'sort_order',
        'km_from',
        'km_to',
        'km_correction_offset',
        'km_correction_from_row',
        'km_correction_direction',
        'status',
        'row_count',
        'notes',
        'imported_by_id',
    ];

    protected $casts = [
        'km_from' => 'decimal:3',
        'km_to' => 'decimal:3',
        'km_correction_offset' => 'decimal:3',
        'km_correction_from_row' => 'integer',
        'row_count' => 'integer',
        'sort_order' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(InfGlmMeasurement::class, 'measurement_id');
    }

    /**
     * Import model override. Falls back to measurement's import model if null.
     */
    public function importModel(): BelongsTo
    {
        return $this->belongsTo(InfGlmImportModel::class, 'import_model_id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(InfGlmMeasurementRow::class, 'measurement_file_id')
            ->orderBy('distance');
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by_id');
    }

    // ========================================
    // Accessors
    // ========================================

    /**
     * Returns the effective import model: own override or parent measurement's model.
     */
    public function getEffectiveImportModelAttribute(): ?InfGlmImportModel
    {
        return $this->importModel ?? $this->measurement?->importModel;
    }

    public function getKmRangeAttribute(): string
    {
        if ($this->km_from !== null && $this->km_to !== null) {
            return "km {$this->km_from} – {$this->km_to}";
        }

        return '—';
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'gray',
            self::STATUS_IMPORTING => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_ERROR => 'danger',
            default => 'gray',
        };
    }
}
