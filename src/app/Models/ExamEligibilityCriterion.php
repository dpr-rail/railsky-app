<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamEligibilityCriterion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_type_id',
        'exam_type_sequence_id',
        'criterion_type',
        'criterion_reference_id',
        'training_content_type_id',
        'training_route_id',
        'training_location_id',
        'prerequisite_exam_type_id',
        'minimum_completions',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'minimum_completions' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the exam type this criterion belongs to
     */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /**
     * Get the exam type sequence this criterion belongs to
     */
    public function examTypeSequence(): BelongsTo
    {
        return $this->belongsTo(ExamTypeSequence::class);
    }

    /**
     * Get the training content type this criterion is based on
     */
    public function trainingContentType(): BelongsTo
    {
        return $this->belongsTo(TrainingContentType::class);
    }

    /**
     * Get the training route this criterion is based on
     */
    public function trainingRoute(): BelongsTo
    {
        return $this->belongsTo(TrainingRoute::class);
    }

    /**
     * Get the training location this criterion is based on
     */
    public function trainingLocation(): BelongsTo
    {
        return $this->belongsTo(TrainingLocation::class);
    }

    /**
     * Get the prerequisite exam type
     */
    public function prerequisiteExamType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class, 'prerequisite_exam_type_id');
    }

    /**
     * Get the referenced criterion (polymorphic-like via criterion_type)
     * Could be TrainingContentType, TrainingRoute, or ExamAssessment
     */
    public function getCriterionReference()
    {
        return match ($this->criterion_type) {
            'training_content' => TrainingContentType::find($this->criterion_reference_id),
            'training_route' => TrainingRoute::find($this->criterion_reference_id),
            'training_location' => TrainingLocation::find($this->criterion_reference_id),
            'previous_exam' => ExamAssessment::find($this->criterion_reference_id),
            default => null,
        };
    }

    /**
     * Scope to only active criteria
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
