<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * GLM Measurement — Logical measurement campaign containing one or more files.
 *
 * A campaign groups multiple .dat measurement files under a single date and
 * description. The actual data rows live on InfGlmMeasurementFile records.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmMeasurement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_glm_measurements';

    // Status constants (aggregate over all files)
    const STATUS_PENDING = 'pending';

    const STATUS_IMPORTING = 'importing';

    const STATUS_COMPLETED = 'completed';

    const STATUS_ERROR = 'error';

    protected $fillable = [
        'line_id',
        'import_model_id',
        'name',
        'measurement_date',
        'measured_by',
        'status',
        'notes',
        'imported_by_id',
    ];

    protected $casts = [
        'measurement_date' => 'date',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function importModel(): BelongsTo
    {
        return $this->belongsTo(InfGlmImportModel::class, 'import_model_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(InfGlmMeasurementFile::class, 'measurement_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * All data rows across all files, ordered by distance.
     */
    public function rows(): HasManyThrough
    {
        return $this->hasManyThrough(
            InfGlmMeasurementRow::class,
            InfGlmMeasurementFile::class,
            'measurement_id',       // FK on inf_glm_measurement_files
            'measurement_file_id',  // FK on inf_glm_measurement_rows
            'id',                   // local key on inf_glm_measurements
            'id'                    // local key on inf_glm_measurement_files
        );
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InfDefect::class, 'glm_measurement_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(InfGlmSection::class, 'measurement_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeOnLine($query, int $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    // ========================================
    // Accessors
    // ========================================

    /**
     * Combined km range across all completed files.
     */
    public function getKmRangeAttribute(): string
    {
        $from = $this->files->min('km_from');
        $to = $this->files->max('km_to');

        if ($from !== null && $to !== null) {
            return "km {$from} – {$to}";
        }

        return '—';
    }

    /**
     * Total row count across all files.
     */
    public function getRowCountAttribute(): int
    {
        return (int) $this->files->sum('row_count');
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
