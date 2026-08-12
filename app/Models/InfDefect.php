<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Defect Model
 *
 * Represents defects found on infrastructure elements.
 * Can be standalone or linked to an inspection execution.
 *
 * Module: Infrastructure
 */
class InfDefect extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_defects';

    // Severity constants
    const SEVERITY_CRITICAL = 'critical';

    const SEVERITY_MAJOR = 'major';

    const SEVERITY_MINOR = 'minor';

    // Status constants
    const STATUS_OPEN = 'open';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_RESOLVED = 'resolved';

    const STATUS_VERIFIED = 'verified';

    protected $fillable = [
        'element_id',
        'line_id',
        'inspection_execution_id',
        'code',
        'title',
        'description',
        'user_notes',
        'km_location',
        // km_from/km_to/section_length_m/sensor_code/value_min/value_max: reserved for
        // optional add-on packages that can generate defects covering a km-range
        // (e.g. from a sensor threshold violation) rather than a single point.
        // Always null without such a package installed. See docs/extension-points.md.
        'km_from',
        'km_to',
        'section_length_m',
        'sensor_code',
        'value_min',
        'value_max',
        'latitude',
        'longitude',
        'severity',
        'status',
        'due_date',
        'reported_by_id',
        'assigned_to_id',
        'resolved_at',
        'resolved_by_id',
        'photos',
    ];

    protected $casts = [
        'km_location' => 'decimal:3',
        'km_from' => 'decimal:3',
        'km_to' => 'decimal:3',
        'section_length_m' => 'decimal:1',
        'value_min' => 'decimal:4',
        'value_max' => 'decimal:4',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'due_date' => 'date',
        'resolved_at' => 'datetime',
        'photos' => 'array',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    public function inspectionExecution(): BelongsTo
    {
        return $this->belongsTo(InfInspectionExecution::class, 'inspection_execution_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS]);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }

    public function scopeOnLine($query, int $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    public function scopeForElement($query, int $elementId)
    {
        return $query->where('element_id', $elementId);
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString());
    }

    // ========================================
    // Accessors
    // ========================================

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_IN_PROGRESS])
            && $this->due_date
            && $this->due_date->isPast();
    }

    public function getSeverityColorAttribute(): string
    {
        return match ($this->severity) {
            self::SEVERITY_CRITICAL => 'danger',
            self::SEVERITY_MAJOR => 'warning',
            self::SEVERITY_MINOR => 'info',
            default => 'gray',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'danger',
            self::STATUS_IN_PROGRESS => 'warning',
            self::STATUS_RESOLVED => 'success',
            self::STATUS_VERIFIED => 'primary',
            default => 'gray',
        };
    }
}
