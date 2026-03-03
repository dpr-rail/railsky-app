<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSessionExaminer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_session_id',
        'examiner_employee_id',
        'role',
        'has_conflict',
        'conflict_notes',
    ];

    protected $casts = [
        'has_conflict' => 'boolean',
    ];

    /**
     * Get the exam session
     */
    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    /**
     * Get the examiner employee
     */
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'examiner_employee_id');
    }

    /**
     * Scope to only lead examiners
     */
    public function scopeLead($query)
    {
        return $query->where('role', 'lead');
    }

    /**
     * Scope to only co-examiners
     */
    public function scopeCoExaminer($query)
    {
        return $query->where('role', 'co_examiner');
    }

    /**
     * Scope to examiners with conflicts
     */
    public function scopeWithConflicts($query)
    {
        return $query->where('has_conflict', true);
    }

    /**
     * Check if this is the lead examiner
     */
    public function isLead(): bool
    {
        return $this->role === 'lead';
    }
}
