<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamAssessment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_session_id',
        'exam_assessment_form_id',
        'assessment_data',
        'result',
        'status',
        'created_by_user_id',
        'created_by_examiner_id',
    ];

    protected $casts = [
        'assessment_data' => 'array',
    ];

    /**
     * Get the exam session
     */
    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    /**
     * Get the assessment form
     */
    public function assessmentForm(): BelongsTo
    {
        return $this->belongsTo(ExamAssessmentForm::class, 'exam_assessment_form_id');
    }

    /**
     * Get the user who created this assessment
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Get the approvals for this assessment
     */
    public function createdByExaminer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_examiner_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ExamAssessmentApproval::class);
    }

    /**
     * Scope to pending assessments
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', [
            'pending_examiner_approval',
            'pending_manager_approval',
        ]);
    }

    /**
     * Scope to approved assessments
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to passed assessments
     */
    public function scopePassed($query)
    {
        return $query->where('result', 'passed');
    }

    /**
     * Scope to failed assessments
     */
    public function scopeFailed($query)
    {
        return $query->where('result', 'failed');
    }

    /**
     * Check if assessment is editable
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected']);
    }

    /**
     * Get next required approval order
     */
    public function getNextApprovalOrder(): ?int
    {
        $maxApproved = $this->approvals()
            ->where('status', 'approved')
            ->max('approval_order');

        return $maxApproved !== null ? $maxApproved + 1 : 1;
    }

    /**
     * Check if all required approvals are complete
     */
    public function hasAllApprovals(): bool
    {
        $form = $this->assessmentForm;

        if (! $form) {
            return false;
        }

        $requiredApprovals = 1; // Lead examiner always required

        if ($form->requires_all_examiners_approval) {
            $requiredApprovals += $this->examSession->coExaminers()->count();
        }

        if ($form->requires_manager_approval) {
            $requiredApprovals += 1;
        }

        $completedApprovals = $this->approvals()
            ->where('status', 'approved')
            ->count();

        return $completedApprovals >= $requiredApprovals;
    }
}
