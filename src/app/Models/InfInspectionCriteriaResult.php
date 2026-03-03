<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Infrastructure Inspection Criteria Result Model
 *
 * Stores individual criterion results for inspection executions.
 * Identical column structure to monitoring_event_criteria_results.
 *
 * Module: Infrastructure
 */
class InfInspectionCriteriaResult extends Model
{
    use HasFactory;

    protected $table = 'inf_inspection_criteria_results';

    protected $fillable = [
        'inspection_execution_id',
        'criteria_name',
        'criteria_code',
        'criteria_type',
        'score',
        'max_score',
        'text_value',
        'boolean_value',
        'timestamp_value',
        'note_value',
        'additional_data',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'boolean_value' => 'boolean',
        'timestamp_value' => 'datetime',
        'additional_data' => 'array',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function inspectionExecution(): BelongsTo
    {
        return $this->belongsTo(InfInspectionExecution::class, 'inspection_execution_id');
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Get percentage score (score / max_score * 100).
     */
    public function getPercentageScore(): ?float
    {
        if ($this->max_score === null || $this->max_score == 0) {
            return null;
        }

        if ($this->score === null) {
            return null;
        }

        return round(($this->score / $this->max_score) * 100, 1);
    }
}
