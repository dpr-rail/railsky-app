<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSession extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_registration_id',
        'exam_type_id',
        'scheduled_date',
        'location',
        'status',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
    ];

    /**
     * Get the exam registration
     */
    public function examRegistration(): BelongsTo
    {
        return $this->belongsTo(ExamRegistration::class);
    }

    /**
     * Get the examiners for this session
     */
    public function examiners(): HasMany
    {
        return $this->hasMany(ExamSessionExaminer::class);
    }

    /**
     * Get the assessment for this session
     */
    public function assessment(): HasOne
    {
        return $this->hasOne(ExamAssessment::class);
    }

    /**
     * Get the lead examiner
     */
    public function leadExaminer(): HasOne
    {
        return $this->hasOne(ExamSessionExaminer::class)->where('role', 'lead');
    }

    /**
     * Get the co-examiners
     */
    public function coExaminers(): HasMany
    {
        return $this->hasMany(ExamSessionExaminer::class)->where('role', 'co_examiner');
    }

    /**
     * Scope to scheduled sessions
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope to upcoming sessions
     */
    public function scopeUpcoming($query)
    {
        return $query->where('scheduled_date', '>', now())
            ->orderBy('scheduled_date');
    }

    /**
     * Check if session has conflicts
     */
    public function hasConflicts(): bool
    {
        return $this->examiners()->where('has_conflict', true)->exists();
    }
}
