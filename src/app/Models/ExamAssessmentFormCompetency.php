<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAssessmentFormCompetency extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_assessment_form_id',
        'qualification_type_id',
        'schema_field_key',
        'assessment_criteria',
        'display_order',
    ];

    protected $casts = [
        'display_order' => 'integer',
    ];

    /**
     * Get the assessment form
     */
    public function assessmentForm(): BelongsTo
    {
        return $this->belongsTo(ExamAssessmentForm::class, 'exam_assessment_form_id');
    }

    /**
     * Get the qualification type (competency)
     */
    public function qualificationType(): BelongsTo
    {
        return $this->belongsTo(QualificationType::class);
    }

    /**
     * Alias for qualificationType
     */
    public function competency(): BelongsTo
    {
        return $this->qualificationType();
    }

    /**
     * Scope ordered by display order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order');
    }
}
